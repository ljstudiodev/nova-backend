<?php

namespace App\DTO\Response\Nfe;

use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;
use App\Enums\NfseStatus;

readonly class NfseCheckResponseDTO implements NfseResponseDTOInterface
{
    public function __construct(
        public ?NfseStatus $status,
        public ?string $chNFSe,
        public ?string $numeroNfe,
        public ?string $emittedAt,
        public ?string $ambiente,
        public ?string $pdfUrl,
        public ?string $xmlUrl,
        public ?string $documentsCached,
        public ?string $errorCode,
        public ?string $errorMessage,
        public ?string $errors,
        public ?string $canceledAt,
        public ?string $cancelXmlUrl,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            status: isset($response->status) ? NfseStatus::tryFrom($response->status) : null,
            chNFSe: $response->chNFSe ?? null,
            numeroNfe: $response->numeroNfe ?? null,
            emittedAt: $response->emittedAt ?? null,
            ambiente: $response->ambiente ?? null,
            pdfUrl: $response->pdfUrl ?? null,
            xmlUrl: $response->xmlUrl ?? null,
            documentsCached: $response->documentsCached ?? null,
            errorCode: $response->errorCode ?? null,
            errorMessage: $response->errorMessage ?? null,
            errors: $response->errors ?? null,
            canceledAt: $response->canceledAt ?? null,
            cancelXmlUrl: $response->cancelXmlUrl ?? null
        );
    }

    public function toArray(): array{
        return [
            'status' => $this->status,
            'chNFSe' => $this->chNFSe,
            'numeroNfe' => $this->numeroNfe,
            'emittedAt' => $this->emittedAt,
            'ambiente' => $this->ambiente,
            'pdfUrl' => $this->pdfUrl,
            'xmlUrl' => $this->xmlUrl,
            'documentsCached' => $this->documentsCached,
            'errorCode' => $this->errorCode,
            'errorMessage' => $this->errorMessage,
            'errors' => $this->errors,
            'canceledAt' => $this->canceledAt,
            'cancelXmlUrl' => $this->cancelXmlUrl,
        ];
    }
}
