<?php

namespace Tests\Unit\Controller;

use App\Actions\Contracts\PaymentAuthActionInterface;
use App\Actions\Contracts\PaymentRecordManagementActionInterface;
use App\Enums\Payment\PaymentStatus;
use App\Jobs\NfseQueueJob;
use App\Jobs\PaymentWebhookNotificationJob;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Rota que a Getnet chama: autenticação Basic, enfileiramento e aplicação do status consultado. */
class PaymentWebhookNotificationTest extends TestCase
{
    private const URL = '/api/webhooks/getnet';

    private const INFO_URL = 'https://api.pre.globalgetnet.com/dpm/hub-payment-info/v1/payments/info/';

    private const PAYMENT_ID = 'b75a4182-b3ff-4c13-a08d-b6a5107f9cfb';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.getnet.pre_domain' => 'https://api.pre.globalgetnet.com',
            'services.getnet.webhook_user' => 'getnet',
            'services.getnet.webhook_password' => 'segredo',
        ]);

        Http::preventStrayRequests();
    }

    #[Test]
    public function it_queues_the_payment_check_and_answers_204_without_calling_the_gateway()
    {
        Queue::fake();

        $this->notify(['payment_id' => self::PAYMENT_ID, 'status' => 'APPROVED'])->assertNoContent();

        Queue::assertPushed(PaymentWebhookNotificationJob::class, fn (PaymentWebhookNotificationJob $job) => $job->transactionId === self::PAYMENT_ID);
        Http::assertNothingSent();
    }

    #[Test]
    #[DataProvider('payloadsWithoutPayment')]
    public function it_accepts_and_ignores_events_without_a_payment(array $payload)
    {
        Queue::fake();

        $this->notify($payload)->assertNoContent();

        Queue::assertNothingPushed();
    }

    public static function payloadsWithoutPayment(): array
    {
        return [
            'cartão atualizado' => [['card_id' => 'c-1']],
            'lista de contestações' => [[['dispute_id' => 'd-1']]],
            'vazio' => [[]],
        ];
    }

    #[Test]
    #[DataProvider('wrongCredentials')]
    public function it_refuses_wrong_credentials(?string $user, ?string $password)
    {
        Queue::fake();

        $this->notify(['payment_id' => self::PAYMENT_ID], $user, $password)->assertStatus(403);

        Queue::assertNothingPushed();
    }

    public static function wrongCredentials(): array
    {
        return [
            'sem header' => [null, null],
            'usuário errado' => ['outro', 'segredo'],
            'senha errada' => ['getnet', 'outra'],
        ];
    }

    #[Test]
    public function it_refuses_everything_when_the_credentials_are_not_configured()
    {
        Queue::fake();
        config(['services.getnet.webhook_user' => null, 'services.getnet.webhook_password' => null]);

        $this->notify(['payment_id' => self::PAYMENT_ID], '', '')->assertStatus(403);

        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_rejects_an_oversized_payment_id()
    {
        Queue::fake();

        $this->notify(['payment_id' => str_repeat('a', 37)])->assertStatus(422);

        Queue::assertNothingPushed();
    }

    #[Test]
    public function it_applies_the_queried_status_and_issues_the_invoice_only_once()
    {
        Queue::fake([NfseQueueJob::class]);
        config(['queue.default' => 'sync']);
        $auth = $this->createMock(PaymentAuthActionInterface::class);
        $auth->method('authenticationToken')->willReturn('token-123');
        app()->instance(PaymentAuthActionInterface::class, $auth);

        $payment = Payment::factory()->pending()->create(['transaction_id' => self::PAYMENT_ID]);
        Http::fake([self::INFO_URL . self::PAYMENT_ID => Http::response(['payment_id' => self::PAYMENT_ID, 'status' => 'APPROVED'])]);

        // o PIX aprovado chega em dois eventos
        $this->notify(['payment_id' => self::PAYMENT_ID, 'status' => 'DENIED'])->assertNoContent();
        $this->notify(['payment_id' => self::PAYMENT_ID])->assertNoContent();

        $this->assertSame(PaymentStatus::APPROVED, $payment->fresh()->status);
        $this->assertDatabaseHas('user_has_courses', ['payment_id' => $payment->id]);
        Queue::assertPushed(NfseQueueJob::class, 1);
    }

    #[Test]
    public function it_does_not_enroll_twice_when_the_model_in_memory_is_outdated()
    {
        Queue::fake();
        $payment = Payment::factory()->pending()->create();
        $outdated = Payment::find($payment->id);
        $action = app(PaymentRecordManagementActionInterface::class);

        $action->applyStatus($payment, PaymentStatus::APPROVED);
        $action->applyStatus($outdated, PaymentStatus::APPROVED);

        Queue::assertPushed(NfseQueueJob::class, 1);
        $this->assertSame(PaymentStatus::APPROVED, $outdated->status);
    }

    private function notify(array $payload, ?string $user = 'getnet', ?string $password = 'segredo')
    {
        $headers = $user === null ? [] : ['Authorization' => 'Basic ' . base64_encode($user . ':' . $password)];


        // só o header, como a Getnet envia
        return $this->postJson(self::URL, $payload, $headers);
    }
}
