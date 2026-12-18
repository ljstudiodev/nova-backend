<?php

namespace App\DTO\Response;

use Carbon\Carbon;

readonly class AzureBlobSasResponseDTO
{
    public function __construct(
        public string $responseUrl,
        public string $blobPath,
        public ?string $sasToken,
        public ?Carbon $expiresAt
    ){}

    public static function fromArray(array $data): self{
        return new self(
            responseUrl: $data['responseUrl'],
            blobPath: $data['blobPath'],
            sasToken: $data['sasToken'] ?? null,
            expiresAt: $data['expiresAt'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'responseUrl' => $this->responseUrl,
            'blobPath' => $this->blobPath,
            'sasToken' => $this->sasToken,
            'expiresAt' => $this->expiresAt
        ];
    }
}
