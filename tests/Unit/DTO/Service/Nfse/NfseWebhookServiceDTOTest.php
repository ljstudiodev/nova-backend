<?php

namespace Tests\Unit\DTO\Service\Nfse;

use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseWebhookServiceDTOTest extends TestCase
{
    #[Test]
    public function it_strips_the_nfse_prefix_from_the_event_to_derive_status()
    {
        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.issued',
            'invoice_id' => 'inv_abc123',
        ]);

        $this->assertSame('issued', $dto->status);
    }

    #[Test]
    public function it_keeps_status_null_when_event_is_missing()
    {
        $dto = NfseWebhookServiceDTO::fromArray([
            'invoice_id' => 'inv_abc123',
        ]);

        $this->assertNull($dto->status);
    }

    #[Test]
    public function it_maps_all_webhook_fields()
    {
        $data = [
            'status' => 'nfse.documents_ready',
            'invoice_id' => 'inv_abc123',
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
            'numeroNfse' => '00001',
            'xmlUrl' => 'https://example.com/nfse.xml',
            'pdfUrl' => 'https://example.com/nfse.pdf',
            'cancelXmlUrl' => 'https://example.com/cancel.xml',
            'errorCode' => 'ERR_001',
            'errorMessage' => 'Falha genérica',
            'cachedAt' => '2026-03-12T19:00:00Z',
            'canceledAt' => '2026-03-12T19:00:00Z',
        ];

        $dto = NfseWebhookServiceDTO::fromArray($data);

        $this->assertSame('documents_ready', $dto->status);
        $this->assertSame('inv_abc123', $dto->invoice_id);
        $this->assertSame('4321000001234', $dto->chNFSe);
        $this->assertSame('00001', $dto->nNFSe);
        $this->assertSame('00001', $dto->numeroNfse);
        $this->assertSame('https://example.com/nfse.xml', $dto->xmlUrl);
        $this->assertSame('https://example.com/nfse.pdf', $dto->pdfUrl);
        $this->assertSame('https://example.com/cancel.xml', $dto->cancelXmlUrl);
        $this->assertSame('ERR_001', $dto->errorCode);
        $this->assertSame('Falha genérica', $dto->errorMessage);
        $this->assertSame('2026-03-12T19:00:00Z', $dto->cachedAt);
        $this->assertSame('2026-03-12T19:00:00Z', $dto->canceledAt);
    }

    #[Test]
    public function to_array_round_trips_all_fields()
    {
        $data = [
            'status' => 'nfse.error',
            'invoice_id' => 'inv_1',
            'errorCode' => 'ERR_002',
            'errorMessage' => 'Documento inválido',
        ];

        $array = NfseWebhookServiceDTO::fromArray($data)->toArray();

        $this->assertSame('error', $array['status']);
        $this->assertSame('inv_1', $array['invoice_id']);
        $this->assertSame('ERR_002', $array['errorCode']);
        $this->assertSame('Documento inválido', $array['errorMessage']);
    }
}
