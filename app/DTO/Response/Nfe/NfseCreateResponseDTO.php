<?php

namespace App\DTO\Response\Nfe;

use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;
use App\Enums\NfseStatus;

readonly class NfseCreateResponseDTO implements NfseResponseDTOInterface
{
    public function __construct(
        public bool $queued,
        public string $invoice_id,
        public string $status,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            queued: $response->queued,
            invoice_id: $response->invoiceId,
            status: $response->status,
        );
    }

    public function toArray(): array{
        return [
            'queued' => $this->queued,
            'invoice_id' => $this->invoice_id,
            'status' => $this->status,
        ];
    }
}
