<?php

namespace Tests\Unit\Validator;

use App\DTO\Response\Nfe\NfseCheckResponseDTO;
use App\DTO\Response\Nfe\NfseCreateResponseDTO;
use App\DTO\Response\Nfe\NfseGetDocResponseDTO;
use App\Enums\NfseStatus;
use App\Enums\RulesToValidators\NfseActionValidators;
use App\Validators\Nfe\NfseApiResponseValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseApiResponseValidatorTest extends TestCase
{
    #[Test]
    public function it_passes_queue_validation_for_a_well_formed_create_response()
    {
        $dto = NfseCreateResponseDTO::fromResponse((object) json_decode(json_encode([
            'queued' => true,
            'invoiceId' => 'inv_abc123',
            'status' => NfseStatus::QUEUED->value,
        ])));

        (new NfseApiResponseValidator())->validate($dto, NfseActionValidators::QUEUE);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_queue_validation_when_status_is_not_a_valid_enum_value()
    {
        $dto = NfseCreateResponseDTO::fromResponse((object) json_decode(json_encode([
            'queued' => true,
            'invoiceId' => 'inv_abc123',
            'status' => 'not_a_real_status',
        ])));

        $this->expectException(ValidationException::class);
        (new NfseApiResponseValidator())->validate($dto, NfseActionValidators::QUEUE);
    }

    #[Test]
    public function it_passes_check_validation_with_only_required_status()
    {
        $dto = NfseCheckResponseDTO::fromResponse((object) json_decode(json_encode(['status' => NfseStatus::PROCESSING->value])));

        (new NfseApiResponseValidator())->validate($dto, NfseActionValidators::CHECK);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_check_validation_when_error_code_is_present_without_error_status()
    {
        $dto = NfseCheckResponseDTO::fromResponse((object) json_decode(json_encode([
            'status' => NfseStatus::ISSUED->value,
            'errorCode' => 'ERR_001',
        ])));

        $this->expectException(ValidationException::class);
        (new NfseApiResponseValidator())->validate($dto, NfseActionValidators::CHECK);
    }

    #[Test]
    public function it_fails_check_validation_for_malformed_emitted_at()
    {
        $dto = NfseCheckResponseDTO::fromResponse((object) json_decode(json_encode([
            'status' => NfseStatus::ISSUED->value,
            'emittedAt' => '12/03/2026',
        ])));

        $this->expectException(ValidationException::class);
        (new NfseApiResponseValidator())->validate($dto, NfseActionValidators::CHECK);
    }

    #[Test]
    public function it_passes_doc_validation_for_valid_pdf_binary()
    {
        $dto = NfseGetDocResponseDTO::fromResponse((object) json_decode(json_encode(['docBin' => '%PDF-1.4 fake content'])));

        (new NfseApiResponseValidator())->validate($dto, NfseActionValidators::DOC);
        $this->assertTrue(true);
    }

    #[Test]
    public function it_fails_doc_validation_for_non_pdf_binary()
    {
        $dto = NfseGetDocResponseDTO::fromResponse((object) json_decode(json_encode(['docBin' => '<html>error</html>'])));

        $this->expectException(ValidationException::class);
        (new NfseApiResponseValidator())->validate($dto, NfseActionValidators::DOC);
    }
}
