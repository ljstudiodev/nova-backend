<?php

namespace Validator;

use App\DTO\Response\AzureBlobSasResponseDTO;
use App\Validators\Azure\AzureBlobSasGeneratorResponseValidator;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobSasGeneratorResponseValidatorTest extends TestCase
{
    private AzureBlobSasGeneratorResponseValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new AzureBlobSasGeneratorResponseValidator();
    }

    private function makeDto(array $overrides = []): AzureBlobSasResponseDTO
    {
        return AzureBlobSasResponseDTO::fromArray(array_merge([
            'responseUrl' => 'https://account.blob.core.windows.net/container/blob.png?sig=abc',
            'blobPath' => 'entities/1/logo.png',
            'sasToken' => 'sig=abc',
            'expiresAt' => Carbon::now()->addHour(),
        ], $overrides));
    }

    #[Test]
    public function it_passes_for_a_dto_with_sas_token_and_expiration()
    {
        $this->validator->validate($this->makeDto());

        $this->assertTrue(true);
    }

    #[Test]
    public function it_passes_for_a_public_dto_without_sas_token_and_expiration()
    {
        $this->validator->validate($this->makeDto([
            'responseUrl' => 'https://account.blob.core.windows.net/container/blob.png',
            'sasToken' => null,
            'expiresAt' => null,
        ]));

        $this->assertTrue(true);
    }

    #[Test]
    public function it_throws_validation_exception_when_response_url_is_empty()
    {
        $this->expectException(ValidationException::class);

        $this->validator->validate($this->makeDto(['responseUrl' => '']));
    }

    #[Test]
    public function it_throws_validation_exception_when_blob_path_is_empty()
    {
        $this->expectException(ValidationException::class);

        $this->validator->validate($this->makeDto(['blobPath' => '']));
    }
}
