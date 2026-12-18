<?php

namespace DTO\Response;

use App\DTO\Response\AzureBlobSasResponseDTO;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobSasResponseDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'responseUrl' => 'response/url',
            'blobPath' => 'blob/path',
            'sasToken' => 'sas-token',
            'expiresAt' => Carbon::parse('2026-01-01')
        ];

        $dto = AzureBlobSasResponseDTO::fromArray($data);

        $this->assertEquals($data['responseUrl'], $dto->responseUrl);
        $this->assertEquals($data['blobPath'], $dto->blobPath);
        $this->assertEquals($data['sasToken'], $dto->sasToken);
        $this->assertEquals($data['expiresAt'], $dto->expiresAt);
    }

    #[Test]
    public function it_creates_dto_with_null_token_and_expiration()
    {
        $dto = AzureBlobSasResponseDTO::fromArray([
            'responseUrl' => 'response/url',
            'blobPath' => 'blob/path',
            'sasToken' => null,
            'expiresAt' => null,
        ]);

        $this->assertNull($dto->sasToken);
        $this->assertNull($dto->expiresAt);
    }

    #[Test]
    public function it_defaults_missing_token_and_expiration_to_null()
    {
        $dto = AzureBlobSasResponseDTO::fromArray([
            'responseUrl' => 'response/url',
            'blobPath' => 'blob/path',
        ]);

        $this->assertNull($dto->sasToken);
        $this->assertNull($dto->expiresAt);
    }

    #[Test]
    public function it_converts_null_token_and_expiration_to_array()
    {
        $dto = AzureBlobSasResponseDTO::fromArray([
            'responseUrl' => 'response/url',
            'blobPath' => 'blob/path',
            'sasToken' => null,
            'expiresAt' => null,
        ]);

        $result = $dto->toArray();

        $this->assertNull($result['sasToken']);
        $this->assertNull($result['expiresAt']);
    }
}
