<?php

namespace App\DTO\Service\Nfse;


readonly class NfseWebhookServiceDTO
{
    public function __construct(
        public ?string $status,
        public ?string $invoice_id,
        public ?string $chNFSe,
        public ?string $nNFSe,
        public ?string $numeroNfse,
        public ?string $xmlUrl,
        public ?string $pdfUrl,
        public ?string $cancelXmlUrl,
        public ?string $errorCode,
        public ?string $errorMessage,
        public ?string $cachedAt,
        public ?string $canceledAt
    ){}

    public static function fromArray(array $data): self
    {
        return new self(
            status: self::convertEventIntoNfseStatus($data['status'] ?? null),
            invoice_id: $data['invoice_id'] ?? null,
            chNFSe: $data['chNFSe'] ?? null,
            nNFSe: $data['nNFSe'] ?? null,
            numeroNfse: $data['numeroNfse'] ?? null,
            xmlUrl: $data['xmlUrl'] ?? null,
            pdfUrl: $data['pdfUrl'] ?? null,
            cancelXmlUrl: $data['cancelXmlUrl'] ?? null,
            errorCode: $data['errorCode'] ?? null,
            errorMessage: $data['errorMessage'] ?? null,
            cachedAt: $data['cachedAt'] ?? null,
            canceledAt: $data['canceledAt'] ?? null
        );
    }

    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'invoice_id' => $this->invoice_id,
            'chNFSe' => $this->chNFSe,
            'nNFSe' => $this->nNFSe,
            'numeroNfse' => $this->numeroNfse,
            'xmlUrl' => $this->xmlUrl,
            'pdfUrl' => $this->pdfUrl,
            'cancelXmlUrl' => $this->cancelXmlUrl,
            'errorCode' => $this->errorCode,
            'errorMessage' => $this->errorMessage,
            'cachedAt' => $this->cachedAt,
            'canceledAt' => $this->canceledAt
        ];
    }

    private static function convertEventIntoNfseStatus(?string $event){
        return $event ? str_replace('nfse.', '', $event) : null;
    }
}
