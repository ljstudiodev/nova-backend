<?php

namespace Tests\Unit\Service;

use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use App\Events\NotificationEvent;
use App\Models\Nfse;
use App\Models\Payment;
use App\Repositories\Implementation\NfseRepository;
use App\Services\Implementation\Nfse\NfseWebhookService;
use App\Validators\Nfe\NfseWebhookValidator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseWebhookServiceTest extends TestCase
{
    private function service(): NfseWebhookService
    {
        return new NfseWebhookService(new NfseWebhookValidator(), new NfseRepository(new Nfse()));
    }

    #[Test]
    public function issued_webhook_updates_the_nfse_status_and_dispatches_a_notification_event()
    {
        Event::fake([NotificationEvent::class]);

        $payment = Payment::factory()->create();
        $nfse = Nfse::factory()->queued()->create(['payment_id' => $payment->id]);

        $this->service()->issuedWebhook(NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.issued',
            'invoice_id' => $nfse->invoice_id,
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ]));

        $this->assertDatabaseHas('nfes', ['id' => $nfse->id, 'status' => 'issued']);
        Event::assertDispatched(NotificationEvent::class, function (NotificationEvent $event) use ($payment) {
            return $event->dto->userNotifiable->is($payment->user)
                && $event->dto->content['chNFSe'] === '4321000001234';
        });
    }

    #[Test]
    public function issued_webhook_fails_validation_for_unknown_invoice()
    {
        Event::fake([NotificationEvent::class]);

        $this->expectException(ValidationException::class);

        $this->service()->issuedWebhook(NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.issued',
            'invoice_id' => 'inv_does_not_exist',
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ]));

        Event::assertNotDispatched(NotificationEvent::class);
    }

    #[Test]
    public function canceled_webhook_updates_the_nfse_status_and_dispatches_a_notification_event()
    {
        Event::fake([NotificationEvent::class]);

        $payment = Payment::factory()->create();
        $nfse = Nfse::factory()->issued()->create(['payment_id' => $payment->id]);

        $this->service()->canceledWebhook(NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.canceled',
            'invoice_id' => $nfse->invoice_id,
            'numeroNfse' => '00001',
            'canceledAt' => '2026-03-12T19:00:00Z',
        ]));

        $this->assertDatabaseHas('nfes', ['id' => $nfse->id, 'status' => 'canceled']);
        Event::assertDispatched(NotificationEvent::class);
    }

    #[Test]
    public function error_webhook_updates_the_nfse_status_and_dispatches_a_notification_event()
    {
        Event::fake([NotificationEvent::class]);

        $payment = Payment::factory()->create();
        $nfse = Nfse::factory()->queued()->create(['payment_id' => $payment->id]);

        $this->service()->errorWebhook(NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.error',
            'invoice_id' => $nfse->invoice_id,
            'errorCode' => 'ERR_001',
            'errorMessage' => 'CNPJ inválido',
        ]));

        $this->assertDatabaseHas('nfes', ['id' => $nfse->id, 'status' => 'error']);
        Event::assertDispatched(NotificationEvent::class, function (NotificationEvent $event) {
            return $event->dto->content['errorCode'] === 'ERR_001';
        });
    }

    #[Test]
    public function doc_ready_webhook_fetches_the_pdf_and_dispatches_a_notification_event()
    {
        Event::fake([NotificationEvent::class]);

        Http::fake([
            'platform.notaas.com.br/*' => Http::response('%PDF-1.4 fake binary', 200),
        ]);

        $payment = Payment::factory()->create();
        $nfse = Nfse::factory()->issued()->create(['payment_id' => $payment->id]);

        $this->service()->docReadyWebhook(NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.documents_ready',
            'invoice_id' => $nfse->invoice_id,
            'xmlUrl' => 'https://example.com/nfse.xml',
            'pdfUrl' => 'https://example.com/nfse.pdf',
            'cancelXmlUrl' => 'https://example.com/cancel.xml',
            'cachedAt' => '2026-03-12T19:00:00Z',
        ]));

        Event::assertDispatched(NotificationEvent::class, function (NotificationEvent $event) {
            return $event->dto->content['nfse_binary'] === '%PDF-1.4 fake binary';
        });
    }
}
