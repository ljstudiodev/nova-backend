<?php

namespace App\DTO\Repository;

use App\Enums\OrderDirection;

readonly class NfseRepositoryDTO
{
    public function __construct(
        public array|string|null $invoice_id,
        public array|int|null $payment_id,
        public ?int $user_id,
        public array|string|null $status,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at
    ){}

    public static function fromArray(array $data): self{
        return new self(
            invoice_id: $data["invoice_id"] ?? null,
            payment_id: $data["payment_id"] ?? null,
            user_id: $data['user_id'] ?? null,
            status: $data["status"] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'invoice_id' => $this->invoice_id,
            'payment_id' => $this->payment_id,
            'user_id' => $this->user_id,
            'status' => $this->status,
        ];
    }
}
