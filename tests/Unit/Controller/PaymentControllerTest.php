<?php

namespace Tests\Unit\Controller;

use App\DTO\Response\Payment\PaymentResponseDTO;
use App\Enums\ActivityTypes;
use App\Enums\OrderDirection;
use App\Enums\Payment\PaymentApiRequest;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Events\ActivityStoreEvent;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use App\Services\Contracts\Payment\PaymentCancellationServiceInterface;
use App\Services\Contracts\Payment\PaymentCardServiceInterface;
use App\Services\Contracts\Payment\PaymentQueryServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Event;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentControllerTest extends TestCase
{
    private function authHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ];
    }

    private function makeResponseDTO(string $transaction_id, PaymentStatus $status, PaymentMethod $method = PaymentMethod::CREDIT): PaymentResponseDTO
    {
        return PaymentResponseDTO::fromArray([
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => $transaction_id,
            'payment_method' => $method,
            'status' => $status,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
        ]);
    }

    private function cardData(array $override = []): array
    {
        return array_merge([
            'payment_method' => PaymentMethod::CREDIT->value,
            'installments' => 1,
            'card_number' => '4111111111111111',
            'card_expiration_month' => '12',
            'card_expiration_year' => '30',
            'card_cardholder_name' => 'ALUNO TESTE',
            'card_security_code' => '123',
            'md' => '3f2b8c1e-5d4a-4b7e-9c2f-1a6d8e0b4c51',
        ], $override);
    }

    private function mockServiceListEmpty(): void
    {
        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldReceive('list')
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(PaymentQueryServiceInterface::class, $service);
    }

    private function expectServiceListNotCalled(): void
    {
        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(PaymentQueryServiceInterface::class, $service);
    }

    // --------------------------------------------------------------
    // LIST
    // --------------------------------------------------------------

    #[Test]
    public function it_returns_paginated_list_with_expected_structure()
    {
        $user = $this->authenticatedUser();
        $payments = Payment::factory()->count(3)->create();
        $paginator = new LengthAwarePaginator($payments, 3, 10, 1);

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn($paginator);
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/payments/list', $this->authHeaders());

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'transaction_id',
                    'payment_method',
                    'status',
                ]
            ]
        ]);
    }

    #[Test]
    public function it_fails_list_with_invalid_user_id_filter()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?user_id=abc',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // SHOW
    // --------------------------------------------------------------

    #[Test]
    public function it_shows_payment_by_transaction_id()
    {
        $user = $this->authenticatedUser();
        $payment = Payment::factory()->create();

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldReceive('showByTransaction')
            ->once()
            ->with($payment->id)
            ->andReturn($this->makeResponseDTO(
                $payment->transaction_id,
                PaymentStatus::APPROVED,
            ));
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/payments/{$payment->id}",
            $this->authHeaders()
        );

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => ['transaction_id', 'payment_method', 'status']
        ]);
        $this->assertEquals($payment->transaction_id, $response->json('data.transaction_id'));
    }

    #[Test]
    public function it_returns_404_when_payment_does_not_exist_on_show(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldNotReceive('showByTransaction');
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            '/api/payments/99999',
            $this->authHeaders()
        );

        $response->assertStatus(404);
    }

    #[Test]
    public function it_denies_show_when_policy_forbids(): void
    {
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $payment = Payment::factory()->create(['user_id' => User::factory()->create()->id]);

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldNotReceive('showByTransaction');
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $response = $this->actingAs($student)->getJson(
            "/api/payments/{$payment->id}",
            $this->authHeaders()
        );

        $response->assertStatus(403);
    }

    // --------------------------------------------------------------
    // CREATE
    // --------------------------------------------------------------

    #[Test]
    public function it_creates_payment_with_valid_data()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $customer = User::factory()->create();

        $responseDto = $this->makeResponseDTO('tx_new_123', PaymentStatus::PENDING);

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldReceive('createAuthorization')->once()->andReturn($responseDto);
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => $course->id,
            ...$this->cardData(),
        ], $this->authHeaders());

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => ['transaction_id', 'payment_method', 'status']
        ]);
    }

    #[Test]
    public function it_fails_create_when_user_id_missing()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'course_id' => $course->id,
            ...$this->cardData(),
        ], $this->authHeaders());

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_create_when_course_id_missing()
    {
        $user = $this->authenticatedUser();
        $customer = User::factory()->create();

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            ...$this->cardData(),
        ], $this->authHeaders());

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_create_when_payment_method_invalid()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $customer = User::factory()->create();

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => $course->id,
            ...$this->cardData(),
            'payment_method' => 'invalid_method',
        ], $this->authHeaders());

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_create_when_body_empty()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [], $this->authHeaders());

        $response->assertStatus(422);
    }

    #[Test]
    public function it_sets_value_from_course_price_ignoring_the_value_sent_by_client(): void
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $customer = User::factory()->create();
        $course = Course::factory()->create(['price' => 250]);

        $responseDto = $this->makeResponseDTO('tx_price_123', PaymentStatus::PENDING);

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldReceive('createAuthorization')
            ->once()
            ->withArgs(fn ($dto) => $dto->value_paid === 250)
            ->andReturn($responseDto);
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => $course->id,
            ...$this->cardData(),
            'value_paid' => 1,
        ], $this->authHeaders());

        $response->assertSuccessful();
    }

    #[Test]
    public function it_rejects_free_and_other_non_card_methods_on_the_card_route(): void
    {
        $user = $this->authenticatedUser();
        $customer = User::factory()->create();
        $course = Course::factory()->create(['price' => 250]);

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        foreach ([PaymentMethod::FREE, PaymentMethod::INSTANT_TRANSFER, PaymentMethod::CREDIT_AUTHORIZATION] as $method) {
            $this->actingAs($user)->postJson('/api/payments/card', [
                'user_id' => $customer->id,
                'course_id' => $course->id,
                ...$this->cardData(),
                'payment_method' => $method->value,
            ], $this->authHeaders())->assertStatus(422);
        }
    }

    #[Test]
    public function it_rejects_a_card_payment_with_badly_formatted_card_data(): void
    {
        $user = $this->authenticatedUser();
        $customer = User::factory()->create();
        $course = Course::factory()->create(['price' => 250]);

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => $course->id,
            ...$this->cardData(),
            'card_number' => '41',
            'card_security_code' => 'ab',
        ], $this->authHeaders())
            ->assertStatus(422)
            ->assertJsonStructure(['data' => ['error' => ['card_number', 'card_security_code']]]);
    }

    #[Test]
    public function it_masks_the_card_data_in_the_error_payload_of_a_failed_request(): void
    {
        $user = $this->authenticatedUser();
        $customer = User::factory()->create();
        $course = Course::factory()->create(['price' => 250]);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => $course->id,
            ...$this->cardData(),
            'card_security_code' => 'ab',
        ], $this->authHeaders())->assertStatus(422);

        $this->assertStringNotContainsString('4111111111111111', $response->getContent());
        $this->assertStringNotContainsString('ALUNO TESTE', $response->getContent());
    }

    #[Test]
    public function it_never_returns_the_card_number_or_security_code(): void
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $customer = User::factory()->create();
        $course = Course::factory()->create(['price' => 250]);

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldReceive('createAuthorization')
            ->once()
            ->andReturn($this->makeResponseDTO('tx_safe', PaymentStatus::PENDING));
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => $course->id,
            ...$this->cardData(),
        ], $this->authHeaders())->assertSuccessful();

        $this->assertStringNotContainsString('4111111111111111', $response->getContent());
        $this->assertStringNotContainsString('"card_security_code"', $response->getContent());
    }

    #[Test]
    public function it_returns_404_when_course_id_is_an_integer_but_does_not_exist_on_create(): void
    {
        $user = $this->authenticatedUser();
        $customer = User::factory()->create();

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => 99999,
            ...$this->cardData(),
        ], $this->authHeaders());

        $response->assertStatus(404);
    }

    #[Test]
    public function it_returns_422_when_course_id_is_not_numeric_on_create(): void
    {
        $user = $this->authenticatedUser();
        $customer = User::factory()->create();

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => 'abc',
            ...$this->cardData(),
        ], $this->authHeaders());

        $response->assertStatus(422);
    }

    #[Test]
    public function it_forces_user_id_to_authenticated_non_admin_on_create(): void
    {
        Event::fake([ActivityStoreEvent::class]);
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $otherUser = User::factory()->create();

        $responseDto = $this->makeResponseDTO('tx_student_123', PaymentStatus::PENDING);

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldReceive('createAuthorization')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id === $student->id;
            })
            ->andReturn($responseDto);
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($student)->postJson('/api/payments/card', [
            'user_id'        => $otherUser->id,
            'course_id'      => $course->id,
            ...$this->cardData(),
        ], $this->authHeaders());

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_user_id_for_admin_on_create(): void
    {
        Event::fake([ActivityStoreEvent::class]);
        $admin = $this->authenticatedUser(\App\Enums\RoleNames::ADMIN->value);
        $course = Course::factory()->create();
        $targetUser = User::factory()->create();

        $responseDto = $this->makeResponseDTO('tx_admin_123', PaymentStatus::PENDING);

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldReceive('createAuthorization')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->user_id === $targetUser->id;
            })
            ->andReturn($responseDto);
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $response = $this->actingAs($admin)->postJson('/api/payments/card', [
            'user_id'        => $targetUser->id,
            'course_id'      => $course->id,
            ...$this->cardData(),
        ], $this->authHeaders());

        $response->assertSuccessful();
    }

    // --------------------------------------------------------------
    // CANCEL
    // --------------------------------------------------------------

    #[Test]
    public function it_cancels_payment_returning_204()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $payment = Payment::factory()->create();

        $service = Mockery::mock(PaymentCancellationServiceInterface::class);
        $service->shouldReceive('cancel')
            ->once()
            ->with($payment->id)
            ->andReturn($payment);
        $this->app->instance(PaymentCancellationServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson(
            "/api/payments/{$payment->id}",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(204);
    }

    #[Test]
    public function it_returns_404_when_payment_does_not_exist_on_cancel(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(PaymentCancellationServiceInterface::class);
        $service->shouldNotReceive('cancel');
        $this->app->instance(PaymentCancellationServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson(
            '/api/payments/99999',
            [],
            $this->authHeaders()
        );

        $response->assertStatus(404);
    }

    #[Test]
    public function it_denies_cancel_when_policy_forbids(): void
    {
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $payment = Payment::factory()->create(['user_id' => User::factory()->create()->id]);

        $service = Mockery::mock(PaymentCancellationServiceInterface::class);
        $service->shouldNotReceive('cancel');
        $this->app->instance(PaymentCancellationServiceInterface::class, $service);

        $response = $this->actingAs($student)->postJson(
            "/api/payments/{$payment->id}",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(403);
    }

    // --------------------------------------------------------------
    // AUTH
    // --------------------------------------------------------------

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/payments/list', ['Accept' => 'application/json'])
            ->assertStatus(401);

        $this->getJson('/api/payments/1', ['Accept' => 'application/json'])
            ->assertStatus(401);

        $this->postJson('/api/payments/card', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
        ])->assertStatus(401);
    }

    // --------------------------------------------------------------
    // LIST - PaymentRequest (filtros) — user_id
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_single_integer_user_id()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?user_id=1',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_array_of_user_ids()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?user_id[]=1&user_id[]=2&user_id[]=3',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_when_user_id_array_contains_non_integer()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?user_id[]=1&user_id[]=abc',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // LIST - course_id
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_single_integer_course_id()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?course_id=5',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_array_of_course_ids()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?course_id[]=1&course_id[]=2',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_string_course_id()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?course_id=xyz',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // LIST - transaction_id
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_transaction_id()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?transaction_id=tx_abc123',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    // --------------------------------------------------------------
    // LIST - payment_method
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_valid_payment_method()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?payment_method=' . PaymentMethod::INSTANT_TRANSFER->value,
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_array_of_payment_methods()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?payment_method[]=' . PaymentMethod::INSTANT_TRANSFER->value
            . '&payment_method[]=' . PaymentMethod::DEBIT->value,
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_invalid_payment_method()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?payment_method=invalid_method',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_list_when_payment_method_array_contains_invalid_value()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?payment_method[]=' . PaymentMethod::INSTANT_TRANSFER->value
            . '&payment_method[]=invalid',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // LIST - perPage
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_integer_per_page()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?perPage=25',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_non_integer_per_page()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?perPage=abc',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // LIST - created_at
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_valid_created_at_range()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?created_at[]=2026-01-01&created_at[]=2026-12-31',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_when_created_at_has_less_than_two_dates()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?created_at[]=2026-01-01',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_list_when_created_at_has_more_than_two_dates()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?created_at[]=2026-01-01&created_at[]=2026-06-01&created_at[]=2026-12-31',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_list_when_created_at_contains_invalid_date()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?created_at[]=not-a-date&created_at[]=2026-12-31',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // LIST - updated_at
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_valid_updated_at_range()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?updated_at[]=2026-01-01&updated_at[]=2026-12-31',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_when_updated_at_contains_invalid_date()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?updated_at[]=2026-01-01&updated_at[]=junk',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // LIST - orderColumn
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_order_column_user_id()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderColumn=user_id',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_order_column_course_id()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderColumn=course_id',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_order_column_payment_method()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderColumn=payment_method',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_order_column_created_at()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderColumn=created_at',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_order_column_updated_at()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderColumn=updated_at',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_invalid_order_column()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderColumn=random_field',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // LIST - orderDirection
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_order_direction_asc()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderDirection=' . OrderDirection::ASC->value,
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_order_direction_desc()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderDirection=' . OrderDirection::DESC->value,
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_invalid_order_direction()
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?orderDirection=SIDEWAYS',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    // --------------------------------------------------------------
    // LIST - combinacao de filtros
    // --------------------------------------------------------------

    #[Test]
    public function it_passes_list_validation_with_multiple_combined_filters()
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/payments/list?'
            . 'user_id=1'
            . '&course_id=2'
            . '&payment_method=' . PaymentMethod::INSTANT_TRANSFER->value
            . '&perPage=15'
            . '&orderColumn=created_at'
            . '&orderDirection=' . OrderDirection::DESC->value,
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    // --------------------------------------------------------------
    // LIST - prepareForValidation (user_id override)
    // --------------------------------------------------------------

    #[Test]
    public function it_forces_user_id_to_authenticated_non_admin_on_list(): void
    {
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $otherUser = User::factory()->create();

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id === $student->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $response = $this->actingAs($student)->getJson(
            "/api/payments/list?user_id={$otherUser->id}",
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_user_id_for_admin_on_list(): void
    {
        $admin = $this->authenticatedUser(\App\Enums\RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->user_id === $targetUser->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $response = $this->actingAs($admin)->getJson(
            "/api/payments/list?user_id={$targetUser->id}",
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_dispatches_activity_store_event_with_create_type_and_payment_id_on_payment_create()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $customer = User::factory()->create();

        $responseDto = PaymentResponseDTO::fromArray([
            'id' => 42,
            'name' => 'Tester',
            'doc' => 'example-123',
            'value_paid' => 123,
            'transaction_id' => 'tx_activity_create',
            'payment_method' => PaymentMethod::CREDIT,
            'status' => PaymentStatus::PENDING,
            'api_request' => PaymentApiRequest::GENERATE_PAYMENT,
        ]);

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldReceive('createAuthorization')->once()->andReturn($responseDto);
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $this->actingAs($user)->postJson('/api/payments/card', [
            'user_id' => $customer->id,
            'course_id' => $course->id,
            ...$this->cardData(),
        ], $this->authHeaders())->assertSuccessful();

        Event::assertDispatchedTimes(ActivityStoreEvent::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) =>
            $event->dto->activity_type === ActivityTypes::CREATE->value
            && $event->dto->payment_id === 42
            && $event->dto->exam_attempt_id === null
            && $event->dto->user_progress_id === null
            && $event->dto->ip_address === '127.0.0.1'
        );
    }

    #[Test]
    public function it_dispatches_activity_store_event_with_delete_type_and_payment_id_on_payment_cancel()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $payment = Payment::factory()->create();

        $service = Mockery::mock(PaymentCancellationServiceInterface::class);
        $service->shouldReceive('cancel')->once()->with($payment->id)->andReturn($payment);
        $this->app->instance(PaymentCancellationServiceInterface::class, $service);

        $this->actingAs($user)->postJson(
            "/api/payments/{$payment->id}",
            [],
            $this->authHeaders()
        )->assertStatus(204);

        Event::assertDispatchedTimes(ActivityStoreEvent::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) =>
            $event->dto->activity_type === ActivityTypes::DELETE->value
            && $event->dto->payment_id === $payment->id
        );
    }

    #[Test]
    public function it_does_not_dispatch_activity_store_event_when_payment_cancel_target_does_not_exist()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();

        $service = Mockery::mock(PaymentCancellationServiceInterface::class);
        $service->shouldNotReceive('cancel');
        $this->app->instance(PaymentCancellationServiceInterface::class, $service);

        $this->actingAs($user)->postJson('/api/payments/99999', [], $this->authHeaders())->assertStatus(404);

        Event::assertNotDispatched(ActivityStoreEvent::class);
    }

    #[Test]
    public function it_does_not_dispatch_activity_store_event_when_payment_create_validation_fails()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();

        $service = Mockery::mock(PaymentCardServiceInterface::class);
        $service->shouldNotReceive('createAuthorization');
        $this->app->instance(PaymentCardServiceInterface::class, $service);

        $this->actingAs($user)->postJson('/api/payments/card', [
            'course_id' => Course::factory()->create()->id,
            ...$this->cardData(),
        ], $this->authHeaders())->assertStatus(422);

        Event::assertNotDispatched(ActivityStoreEvent::class);
    }

    #[Test]
    public function it_shows_payment_by_idempotency_key(): void
    {
        $user = $this->authenticatedUser();
        $payment = Payment::factory()->create(['key_create_authorization' => 'key-show']);

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldReceive('showByIdempotencyKey')
            ->once()
            ->with('key-show')
            ->andReturn($this->makeResponseDTO($payment->transaction_id, PaymentStatus::APPROVED));
        $service->shouldNotReceive('showByTransaction');
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/payments/idempotency/key-show', $this->authHeaders());

        $response->assertSuccessful();
        $this->assertSame($payment->transaction_id, $response->json('data.transaction_id'));
    }

    #[Test]
    public function it_returns_404_when_the_idempotency_key_is_unknown(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldNotReceive('showByIdempotencyKey');
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $this->actingAs($user)
            ->getJson('/api/payments/idempotency/unknown-key', $this->authHeaders())
            ->assertStatus(404);
    }

    #[Test]
    public function it_denies_show_by_idempotency_key_when_policy_forbids(): void
    {
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $payment = Payment::factory()->create([
            'user_id' => User::factory()->create()->id,
            'key_cancel' => 'key-denied',
        ]);

        $service = Mockery::mock(PaymentQueryServiceInterface::class);
        $service->shouldNotReceive('showByIdempotencyKey');
        $this->app->instance(PaymentQueryServiceInterface::class, $service);

        $this->actingAs($student)
            ->getJson('/api/payments/idempotency/key-denied', $this->authHeaders())
            ->assertStatus(403);
    }
}
