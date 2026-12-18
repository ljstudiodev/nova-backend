<?php

namespace Controller;

use App\DTO\Response\Nfe\NfseCheckResponseDTO;
use App\Enums\NfseStatus;
use App\Enums\RoleNames;
use App\Jobs\NfseCancelJob;
use App\Jobs\NfseCanceledJob;
use App\Jobs\NfseDocReadyJob;
use App\Jobs\NfseErrorJob;
use App\Jobs\NfseIssuedJob;
use App\Models\Nfse;
use App\Models\Payment;
use App\Services\Contracts\Nfse\NfseServiceInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseControllerTest extends TestCase
{
    private string $webhookSecret = 'test-notaas-secret';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.notaas.webhook_secret' => $this->webhookSecret]);
    }

    private function authHeaders(): array
    {
        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ];
    }

    private function webhookHeaders(array $payload): array
    {
        $signature = 'sha256=' . hash_hmac('sha256', json_encode($payload), $this->webhookSecret);

        return [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Notaas-Signature' => $signature,
        ];
    }

    // --------------------------------------------------------------
    // ISSUED WEBHOOK
    // --------------------------------------------------------------

    #[Test]
    public function it_dispatches_issued_job_for_a_valid_signed_payload(): void
    {
        Queue::fake();
        $nfse = Nfse::factory()->queued()->create();

        $payload = [
            'event' => 'nfse.issued',
            'data' => [
                'invoiceId' => $nfse->invoice_id,
                'chNFSe' => '4321000001234',
                'nNFSe' => '00001',
            ],
        ];

        $response = $this->postJson(
            '/api/webhooks/notaas/issued',
            $payload,
            $this->webhookHeaders($payload)
        );

        $response->assertSuccessful();
        Queue::assertPushed(NfseIssuedJob::class);
    }

    #[Test]
    public function it_rejects_issued_webhook_with_invalid_signature(): void
    {
        Queue::fake();
        $nfse = Nfse::factory()->queued()->create();

        $payload = [
            'event' => 'nfse.issued',
            'data' => [
                'invoiceId' => $nfse->invoice_id,
                'chNFSe' => '4321000001234',
                'nNFSe' => '00001',
            ],
        ];

        $response = $this->postJson('/api/webhooks/notaas/issued', $payload, [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Notaas-Signature' => 'sha256=wrong',
        ]);

        $response->assertStatus(403);
        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_rejects_issued_webhook_for_unknown_invoice(): void
    {
        Queue::fake();

        $payload = [
            'event' => 'nfse.issued',
            'data' => [
                'invoiceId' => 'inv_does_not_exist',
                'chNFSe' => '4321000001234',
                'nNFSe' => '00001',
            ],
        ];

        $response = $this->postJson(
            '/api/webhooks/notaas/issued',
            $payload,
            $this->webhookHeaders($payload)
        );

        $response->assertStatus(422);
        Queue::assertNothingPushed();
    }

    // --------------------------------------------------------------
    // CANCELED WEBHOOK
    // --------------------------------------------------------------

    #[Test]
    public function it_dispatches_canceled_job_for_a_valid_signed_payload(): void
    {
        Queue::fake();
        $nfse = Nfse::factory()->issued()->create();

        $payload = [
            'event' => 'nfse.canceled',
            'data' => [
                'invoiceId' => $nfse->invoice_id,
                'numeroNfse' => '00001',
                'canceledAt' => '2026-03-12T19:00:00Z',
            ],
        ];

        $response = $this->postJson(
            '/api/webhooks/notaas/canceled',
            $payload,
            $this->webhookHeaders($payload)
        );

        $response->assertSuccessful();
        Queue::assertPushed(NfseCanceledJob::class);
    }

    #[Test]
    public function it_rejects_canceled_webhook_with_invalid_signature(): void
    {
        Queue::fake();
        $nfse = Nfse::factory()->issued()->create();

        $payload = [
            'event' => 'nfse.canceled',
            'data' => [
                'invoiceId' => $nfse->invoice_id,
                'numeroNfse' => '00001',
                'canceledAt' => '2026-03-12T19:00:00Z',
            ],
        ];

        $response = $this->postJson('/api/webhooks/notaas/canceled', $payload, [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'X-Notaas-Signature' => 'sha256=wrong',
        ]);

        $response->assertStatus(403);
        Queue::assertNothingPushed();
    }

    // --------------------------------------------------------------
    // ERROR WEBHOOK
    // --------------------------------------------------------------

    #[Test]
    public function it_dispatches_error_job_for_a_valid_signed_payload(): void
    {
        Queue::fake();
        $nfse = Nfse::factory()->queued()->create();

        $payload = [
            'event' => 'nfse.error',
            'data' => [
                'invoiceId' => $nfse->invoice_id,
                'errorCode' => 'ERR_001',
                'errorMessage' => 'CNPJ inválido',
            ],
        ];

        $response = $this->postJson(
            '/api/webhooks/notaas/error',
            $payload,
            $this->webhookHeaders($payload)
        );

        $response->assertSuccessful();
        Queue::assertPushed(NfseErrorJob::class);
    }

    // --------------------------------------------------------------
    // DOC READY WEBHOOK
    // --------------------------------------------------------------

    #[Test]
    public function it_dispatches_doc_ready_job_for_a_valid_signed_payload(): void
    {
        Queue::fake();
        $nfse = Nfse::factory()->issued()->create();

        $payload = [
            'event' => 'nfse.' . NfseStatus::DOC_READY->value,
            'data' => [
                'invoiceId' => $nfse->invoice_id,
                'xmlUrl' => 'https://example.com/nfse.xml',
                'pdfUrl' => 'https://example.com/nfse.pdf',
                'cancelXmlUrl' => 'https://example.com/cancel.xml',
                'cachedAt' => '2026-03-12T19:00:00Z',
            ],
        ];

        $response = $this->postJson(
            '/api/webhooks/notaas/doc_ready',
            $payload,
            $this->webhookHeaders($payload)
        );

        $response->assertSuccessful();
        Queue::assertPushed(NfseDocReadyJob::class);
    }

    // --------------------------------------------------------------
    // LIST
    // --------------------------------------------------------------

    #[Test]
    public function it_lists_nfes_for_an_authenticated_user(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('list')->once()->andReturn(new Collection());
        $this->app->instance(NfseServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/nfse/list', $this->authHeaders());

        $response->assertSuccessful();
    }

    #[Test]
    public function it_requires_authentication_to_list(): void
    {
        $this->getJson('/api/nfse/list', ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    // --------------------------------------------------------------
    // LIST - filtros (NfseListRequest)
    // --------------------------------------------------------------

    private function mockServiceListEmpty(): void
    {
        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('list')->andReturn(new Collection());
        $this->app->instance(NfseServiceInterface::class, $service);
    }

    private function expectServiceListNotCalled(): void
    {
        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(NfseServiceInterface::class, $service);
    }

    #[Test]
    public function it_passes_list_validation_with_single_integer_invoice_id(): void
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson('/api/nfse/list?invoice_id=1', $this->authHeaders());

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_array_of_invoice_ids(): void
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/nfse/list?invoice_id[]=1&invoice_id[]=2',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_when_invoice_id_is_non_integer(): void
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson('/api/nfse/list?invoice_id=abc', $this->authHeaders());

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_list_when_invoice_id_array_contains_non_integer(): void
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/nfse/list?invoice_id[]=1&invoice_id[]=abc',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_passes_list_validation_with_single_integer_payment_id(): void
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson('/api/nfse/list?payment_id=1', $this->authHeaders());

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_array_of_payment_ids(): void
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/nfse/list?payment_id[]=1&payment_id[]=2',
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_when_payment_id_is_non_integer(): void
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson('/api/nfse/list?payment_id=abc', $this->authHeaders());

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_list_when_payment_id_array_contains_non_integer(): void
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/nfse/list?payment_id[]=1&payment_id[]=abc',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_passes_list_validation_with_a_valid_status(): void
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/nfse/list?status=' . NfseStatus::ISSUED->value,
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_validation_with_an_array_of_valid_statuses(): void
    {
        $user = $this->authenticatedUser();
        $this->mockServiceListEmpty();

        $response = $this->actingAs($user)->getJson(
            '/api/nfse/list?status[]=' . NfseStatus::ISSUED->value . '&status[]=' . NfseStatus::CANCELED->value,
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_an_invalid_status(): void
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson('/api/nfse/list?status=invalid_status', $this->authHeaders());

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_list_when_status_array_contains_an_invalid_value(): void
    {
        $user = $this->authenticatedUser();
        $this->expectServiceListNotCalled();

        $response = $this->actingAs($user)->getJson(
            '/api/nfse/list?status[]=' . NfseStatus::ISSUED->value . '&status[]=invalid_status',
            $this->authHeaders()
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_forces_user_id_to_authenticated_non_admin_on_list(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $otherUser = \App\Models\User::factory()->create();

        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->user_id === $student->id)
            ->andReturn(new Collection());
        $this->app->instance(NfseServiceInterface::class, $service);

        $response = $this->actingAs($student)->getJson(
            "/api/nfse/list?user_id={$otherUser->id}",
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_user_id_for_admin_on_list(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $targetUser = \App\Models\User::factory()->create();

        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->user_id === $targetUser->id)
            ->andReturn(new Collection());
        $this->app->instance(NfseServiceInterface::class, $service);

        $response = $this->actingAs($admin)->getJson(
            "/api/nfse/list?user_id={$targetUser->id}",
            $this->authHeaders()
        );

        $response->assertSuccessful();
    }

    // --------------------------------------------------------------
    // SHOW
    // --------------------------------------------------------------

    #[Test]
    public function it_shows_nfse_owned_by_the_authenticated_user(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $payment = Payment::factory()->create(['user_id' => $user->id]);
        $nfse = Nfse::factory()->issued()->create(['payment_id' => $payment->id]);

        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldReceive('show')
            ->once()
            ->andReturn(NfseCheckResponseDTO::fromResponse((object) json_decode(json_encode([
                'status' => NfseStatus::ISSUED->value,
                'numeroNfe' => '00001',
            ]))));
        $this->app->instance(NfseServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/nfse/{$nfse->invoice_id}",
            $this->authHeaders()
        );

        $response->assertSuccessful();
        $this->assertSame('00001', $response->json('data.numeroNfe'));
    }

    #[Test]
    public function it_denies_show_for_another_users_nfse(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $nfse = Nfse::factory()->issued()->create();

        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldNotReceive('show');
        $this->app->instance(NfseServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/nfse/{$nfse->invoice_id}",
            $this->authHeaders()
        );

        $response->assertStatus(403);
    }

    #[Test]
    public function it_returns_404_when_nfse_does_not_exist_on_show(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(NfseServiceInterface::class);
        $service->shouldNotReceive('show');
        $this->app->instance(NfseServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            '/api/nfse/inv_does_not_exist',
            $this->authHeaders()
        );

        $response->assertStatus(404);
    }

    // --------------------------------------------------------------
    // CANCEL
    // --------------------------------------------------------------

    #[Test]
    public function it_dispatches_cancel_job_for_admin(): void
    {
        Queue::fake();
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $nfse = Nfse::factory()->issued()->create();

        $response = $this->actingAs($admin)->postJson(
            "/api/nfse/{$nfse->invoice_id}",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(202);
        Queue::assertPushed(NfseCancelJob::class);
    }

    #[Test]
    public function it_denies_cancel_for_non_admin_roles(): void
    {
        Queue::fake();
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $nfse = Nfse::factory()->issued()->create();

        $response = $this->actingAs($student)->postJson(
            "/api/nfse/{$nfse->invoice_id}",
            [],
            $this->authHeaders()
        );

        $response->assertStatus(403);
        Queue::assertNothingPushed();
    }
}
