<?php

namespace Tests\Unit\Service;

use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\DTO\Response\Payment\PaymentGetTransactionResponseDTO;
use App\DTO\Response\Payment\PaymentResponseDTO;
use App\DTO\Service\PaymentServiceDTO;
use App\Enums\Payment\PaymentApiRequest;
use App\Enums\Payment\PaymentCardBrand;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Models\Course;
use App\Models\Payment;
use App\Models\User;
use App\Repositories\Contracts\PaymentRepositoryInterface;
use App\Services\Implementation\Payment\PaymentQueryService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentQueryServiceTest extends TestCase
{
    #[Test]
    public function it_lists_payments_returning_paginator()
    {
        $payments = Payment::factory()->count(3)->create();
        $paginator = new LengthAwarePaginator($payments, 3, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray([]);
        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(3, $result->items());
    }

    #[Test]
    public function it_filters_list_by_user_id()
    {
        $user = User::factory()->create();
        $payment = Payment::factory()->create(['user_id' => $user->id]);
        $paginator = new LengthAwarePaginator([$payment], 1, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray(['user_id' => $user->id]);
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
    }

    #[Test]
    public function it_fails_list_when_order_column_is_invalid()
    {
        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldNotReceive('getPayments');

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray(['orderColumn' => 'invalid_field']);

        $this->expectException(ValidationException::class);
        $service->list($dto);
    }

    #[Test]
    public function it_filters_list_by_multiple_user_ids()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $payments = Payment::factory()->count(2)->create();
        $paginator = new LengthAwarePaginator($payments, 2, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray(['user_id' => [$user1->id, $user2->id]]);
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
    }

    #[Test]
    public function it_filters_list_by_single_course_id()
    {
        $course = Course::factory()->create();
        $payment = Payment::factory()->create(['course_id' => $course->id]);
        $paginator = new LengthAwarePaginator([$payment], 1, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray(['course_id' => $course->id]);
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
    }

    #[Test]
    public function it_filters_list_by_multiple_course_ids()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $payments = Payment::factory()->count(2)->create();
        $paginator = new LengthAwarePaginator($payments, 2, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray(['course_id' => [$course1->id, $course2->id]]);
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
    }

    #[Test]
    public function it_filters_list_by_single_payment_method()
    {
        $payment = Payment::factory()->pix()->create();
        $paginator = new LengthAwarePaginator([$payment], 1, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray(['payment_method' => PaymentMethod::INSTANT_TRANSFER->value]);
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
    }

    #[Test]
    public function it_filters_list_by_transaction_id()
    {
        $payment = Payment::factory()->create();
        $paginator = new LengthAwarePaginator([$payment], 1, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray(['transaction_id' => $payment->transaction_id]);
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
    }

    #[Test]
    public function it_passes_list_with_valid_order_column_and_direction()
    {
        $payment = Payment::factory()->create();
        $paginator = new LengthAwarePaginator([$payment], 1, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray([
            'orderColumn' => 'created_at',
            'orderDirection' => 'ASC',
        ]);
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
    }

    // --------------------------------------------------------------
    // list() - FAIL branches do PaymentValidator GET
    // --------------------------------------------------------------

    #[Test]
    public function it_fails_list_when_user_id_array_contains_non_integer()
    {
        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldNotReceive('getPayments');

        $service = $this->make(PaymentQueryService::class, $repository);

        // Array com elemento nao-int dispara o fail() do closure
        $dto = PaymentServiceDTO::fromArray(['user_id' => ['abc', 1]]);

        $this->expectException(ValidationException::class);
        $service->list($dto);
    }

    #[Test]
    public function it_fails_list_when_course_id_array_contains_non_integer()
    {
        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldNotReceive('getPayments');

        $service = $this->make(PaymentQueryService::class, $repository);

        $dto = PaymentServiceDTO::fromArray(['course_id' => ['xyz', 5]]);

        $this->expectException(ValidationException::class);
        $service->list($dto);
    }

    #[Test]
    public function it_fails_list_when_payment_method_array_contains_invalid_value()
    {
        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldNotReceive('getPayments');

        $service = $this->make(PaymentQueryService::class, $repository);

        // Constroi DTO direto para passar array (fromArray usa tryFrom e nao aceita array)
        $dto = new PaymentServiceDTO(
            user_id: null,
            course_id: null,
            transaction_id: null,
            name: null,
            doc: null,
            value_paid: null,
            payment_method: ['invalid_method', 'INSTANT_TRANSFER'],
            payment_status: null,
            card_brand: null,
            card_number: null,
            installments: null,
            perPage: null,
            orderColumn: null,
            orderDirection: null,
            created_at: null,
            updated_at: null,
        );

        $this->expectException(ValidationException::class);
        $service->list($dto);
    }

    #[Test]
    public function it_passes_list_with_array_of_payment_methods_via_direct_dto()
    {
        $paginator = new LengthAwarePaginator([], 0, 10, 1);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPayments')
            ->once()
            ->andReturn($paginator);

        $service = $this->make(PaymentQueryService::class, $repository);

        // DTO direto para passar array de enums (fromArray nao suporta)
        $dto = new PaymentServiceDTO(
            user_id: null,
            course_id: null,
            transaction_id: null,
            name: null,
            doc: null,
            value_paid: null,
            payment_method: [PaymentMethod::INSTANT_TRANSFER, PaymentMethod::DEBIT],
            payment_status: null,
            card_brand: null,
            card_number: null,
            installments: null,
            perPage: null,
            orderColumn: null,
            orderDirection: null,
            created_at: null,
            updated_at: null,
        );

        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    // --------------------------------------------------------------
    // show()
    // --------------------------------------------------------------

    #[Test]
    public function it_shows_payment_delegating_to_check_action()
    {
        $user = User::factory()->create(['user_doc' => '529.982.247-25']);
        $course = Course::factory()->create(['price' => 250]);
        $payment = Payment::factory()->card()->approved()->create([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'transaction_id' => 'pay-1',
            'value_paid' => 250,
        ]);

        $gatewayDto = PaymentGetTransactionResponseDTO::fromResponse((object) json_decode(json_encode([
            'payment_id' => 'pay-1',
            'status' => 'APPROVED',
            'payment' => ['number_installments' => 2, 'card' => ['brand' => 'VISA']],
        ])));

        $checkAction = Mockery::mock(PaymentRecordManagementActionInterface::class);
        $checkAction->shouldReceive('getTransaction')->once()->with($payment)->andReturn($gatewayDto);
        $this->app->instance(PaymentRecordManagementActionInterface::class, $checkAction);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPaymentById')->once()->with($payment->id)->andReturn($payment);

        $result = ($this->make(PaymentQueryService::class, $repository))->showByTransaction($payment->id);

        $this->assertInstanceOf(PaymentResponseDTO::class, $result);
        $this->assertSame($payment->id, $result->id);
        $this->assertSame('pay-1', $result->transaction_id);
        $this->assertSame(PaymentStatus::APPROVED, $result->status);
        $this->assertSame(PaymentApiRequest::CHECK_PAYMENT, $result->api_request);
        $this->assertSame($user->name, $result->name);
        $this->assertSame('52998224725', $result->doc);
        $this->assertSame(250, $result->value_paid);
        $this->assertSame(PaymentCardBrand::VISA, $result->card_brand);
        $this->assertSame('2', $result->installments);
        $this->assertNull($result->card_last_digits);
        $this->assertSame('APPROVED', $result->gateway_raw_response['status']);
    }

    #[Test]
    public function it_shows_payment_by_idempotency_key_delegating_to_the_action()
    {
        $user = User::factory()->create(['user_doc' => '529.982.247-25']);
        $payment = Payment::factory()->card()->approved()->create([
            'user_id' => $user->id,
            'transaction_id' => 'pay-1',
            'value_paid' => 250,
        ]);

        $gatewayDto = \App\DTO\Response\Payment\PaymentGetByIdempotentKeyResponseDTO::fromResponse((object) json_decode(json_encode([
            'idempotency_key' => 'key-1',
            'items' => [['type' => 'response', 'content' => ['status' => 'APPROVED']]],
        ])));

        $action = Mockery::mock(PaymentRecordManagementActionInterface::class);
        $action->shouldReceive('getTransactionByIdempotencyKey')->once()->with($payment, 'key-1')->andReturn($gatewayDto);
        $this->app->instance(PaymentRecordManagementActionInterface::class, $action);

        $repository = Mockery::mock(PaymentRepositoryInterface::class);
        $repository->shouldReceive('getPaymentByIdempotencyKey')->once()->with('key-1')->andReturn($payment);

        $result = ($this->make(PaymentQueryService::class, $repository))->showByIdempotencyKey('key-1');

        $this->assertSame($payment->id, $result->id);
        $this->assertSame('pay-1', $result->transaction_id);
        $this->assertSame(PaymentStatus::APPROVED, $result->status);
        $this->assertSame(PaymentApiRequest::CHECK_PAYMENT, $result->api_request);
        $this->assertSame('52998224725', $result->doc);
        $this->assertSame(250, $result->value_paid);
        $this->assertNull($result->card_brand);
        $this->assertNull($result->installments);
        $this->assertSame('APPROVED', $result->gateway_raw_response['status']);
    }

    private function make(string $class, PaymentRepositoryInterface $repository)
    {
        return $this->app->makeWith($class, ['paymentRepository' => $repository]);
    }
}
