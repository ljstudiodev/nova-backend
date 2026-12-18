<?php

namespace App\DTO\Response\Payment;

/** Resposta 200 de validations. eci, cavv e ds_trans_id acompanham o pagamento autenticado. */
readonly class PaymentValidate3DSResponseDTO
{
    public function __construct(
        public ?string $transaction_id,
        public ?string $md,
        public ?int $tx_id,
        public ?string $xid,
        public ?string $status,
        public ?string $protocol,
        public ?string $operation,
        public ?string $eci,
        public ?string $cavv,
        public ?string $ds_trans_id,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            transaction_id: $response->transaction_id ?? null,
            md: $response->md ?? null,
            tx_id: $response->tx_id ?? null,
            xid: $response->xid ?? null,
            status: $response->status ?? null,
            protocol: $response->protocol ?? null,
            operation: $response->operation ?? null,
            eci: $response->eci ?? null,
            cavv: $response->cavv ?? null,
            ds_trans_id: $response->ds_trans_id ?? null,
        );
    }

    public function toArray(): array{
        return [
            'transaction_id' => $this->transaction_id,
            'md' => $this->md,
            'tx_id' => $this->tx_id,
            'xid' => $this->xid,
            'status' => $this->status,
            'protocol' => $this->protocol,
            'operation' => $this->operation,
            'eci' => $this->eci,
            'cavv' => $this->cavv,
            'ds_trans_id' => $this->ds_trans_id,
        ];
    }
}
