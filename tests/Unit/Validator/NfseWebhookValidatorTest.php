<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Nfse\NfseWebhookServiceDTO;
use App\Enums\RulesToValidators\NfseWebhookValidators;
use App\Models\Nfse;
use App\Validators\Nfe\NfseWebhookValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseWebhookValidatorTest extends TestCase
{
    #[Test]
    public function it_passes_issued_validation_with_correct_status_and_fields()
    {
        $nfse = Nfse::factory()->create();

        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.issued',
            'invoice_id' => $nfse->invoice_id,
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ]);

        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::ISSUED);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_issued_validation_when_status_does_not_match()
    {
        $nfse = Nfse::factory()->create();

        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.canceled',
            'invoice_id' => $nfse->invoice_id,
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ]);

        $this->expectException(ValidationException::class);
        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::ISSUED);
    }

    #[Test]
    public function it_fails_issued_validation_for_nonexistent_invoice()
    {
        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.issued',
            'invoice_id' => 'inv_does_not_exist',
            'chNFSe' => '4321000001234',
            'nNFSe' => '00001',
        ]);

        $this->expectException(ValidationException::class);
        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::ISSUED);
    }

    #[Test]
    public function it_passes_canceled_validation_with_all_fields()
    {
        $nfse = Nfse::factory()->create();

        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.canceled',
            'invoice_id' => $nfse->invoice_id,
            'numeroNfse' => '00001',
            'canceledAt' => '2026-03-12T19:00:00Z',
        ]);

        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::CANCELED);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_canceled_validation_without_canceled_at()
    {
        $nfse = Nfse::factory()->create();

        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.canceled',
            'invoice_id' => $nfse->invoice_id,
            'numeroNfse' => '00001',
        ]);

        $this->expectException(ValidationException::class);
        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::CANCELED);
    }

    #[Test]
    public function it_passes_doc_ready_validation_with_all_urls()
    {
        $nfse = Nfse::factory()->create();

        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.documents_ready',
            'invoice_id' => $nfse->invoice_id,
            'xmlUrl' => 'https://example.com/nfse.xml',
            'pdfUrl' => 'https://example.com/nfse.pdf',
            'cancelXmlUrl' => 'https://example.com/cancel.xml',
            'cachedAt' => '2026-03-12T19:00:00Z',
        ]);

        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::DOC_READY);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_doc_ready_validation_with_invalid_url()
    {
        $nfse = Nfse::factory()->create();

        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.documents_ready',
            'invoice_id' => $nfse->invoice_id,
            'xmlUrl' => 'not-a-url',
            'pdfUrl' => 'https://example.com/nfse.pdf',
            'cancelXmlUrl' => 'https://example.com/cancel.xml',
            'cachedAt' => '2026-03-12T19:00:00Z',
        ]);

        $this->expectException(ValidationException::class);
        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::DOC_READY);
    }

    #[Test]
    public function it_passes_error_validation_with_code_and_message()
    {
        $nfse = Nfse::factory()->create();

        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.error',
            'invoice_id' => $nfse->invoice_id,
            'errorCode' => 'ERR_001',
            'errorMessage' => 'CNPJ do tomador inválido',
        ]);

        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::ERROR);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_error_validation_without_error_message()
    {
        $nfse = Nfse::factory()->create();

        $dto = NfseWebhookServiceDTO::fromArray([
            'status' => 'nfse.error',
            'invoice_id' => $nfse->invoice_id,
            'errorCode' => 'ERR_001',
        ]);

        $this->expectException(ValidationException::class);
        (new NfseWebhookValidator())->validate($dto, NfseWebhookValidators::ERROR);
    }
}
