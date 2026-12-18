<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;

readonly class PaymentAuthenticationRepositoryDTO
{
    public function __construct(
        public array|null|int $payment_id,
        public ?string $md,
        public ?string $transaction_id,
        public ?string $card_fingerprint,
        public ?int $tx_id,
        public ?string $xid,
        public ?string $protocol,
        public string|array|null $status, // Payment3DSStatus
        public ?string $eci,
        public ?string $cavv,
        public ?string $ds_trans_id,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            payment_id: $data['payment_id'] ?? null,
            md: $data['md'] ?? null,
            transaction_id: $data['transaction_id'] ?? null,
            card_fingerprint: $data['card_fingerprint'] ?? null,
            tx_id: $data['tx_id'] ?? null,
            xid: $data['xid'] ?? null,
            protocol: $data['protocol'] ?? null,
            status: $data['status'] ?? null,
            eci: $data['eci'] ?? null,
            cavv: $data['cavv'] ?? null,
            ds_trans_id: $data['ds_trans_id'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
        );
    }

    /** Só as colunas da tabela. */
    public function toArray(): array{
        return [
            'payment_id' => $this->payment_id,
            'md' => $this->md,
            'transaction_id' => $this->transaction_id,
            'card_fingerprint' => $this->card_fingerprint,
            'tx_id' => $this->tx_id,
            'xid' => $this->xid,
            'protocol' => $this->protocol,
            'status' => $this->status,
            'eci' => $this->eci,
            'cavv' => $this->cavv,
            'ds_trans_id' => $this->ds_trans_id,
        ];
    }
}
