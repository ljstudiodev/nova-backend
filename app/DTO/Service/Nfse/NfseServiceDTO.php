<?php

namespace App\DTO\Service\Nfse;

use App\Enums\OrderDirection;
use Carbon\Carbon;

readonly class NfseServiceDTO
{
    public function __construct(
        public array|string|null $invoice_id,
        public array|int|string|null $payment_id,
        public ?int $user_id,
        public array|string|null $status,
        public ?string $doc,
        public ?string $name,
        public ?int $value,
        public ?float $tax,
        public ?string $description,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at
    ){}

    public static function fromArray(array $data): self{
        return new self(
            invoice_id: $data["invoice_id"] ?? null,
            payment_id: $data['payment_id'] ?? null,
            user_id: $data['user_id'] ?? null,
            status: $data["status"] ?? null,
            doc: $data['doc'] ?? null,
            name: $data['name'] ?? null,
            value: $data['value'] ?? null,
            tax: $data['tax'] ?? null,
            description: $data['description'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: isset($data['created_at']) ? self::setDateRange($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? self::setDateRange($data['updated_at']) : null
        );
    }

    public function toArray(): array{
        return [
            'invoice_id' => $this->invoice_id,
            'payment_id' => $this->payment_id,
            'user_id' => $this->user_id,
            'status' => $this->status,
            'doc' => $this->doc,
            'name' => $this->name,
            'value' => $this->value,
            'tax' => $this->tax,
            'description' => $this->description,
            'perPage' => $this->perPage,
            'orderColumn' => $this->orderColumn,
            'orderDirection' => $this->orderDirection,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }

    private static function setDateRange(array $dateRange): array{
        return [
            Carbon::parse($dateRange[0])->startOfDay()->format("Y-m-d H:i:s"),
            Carbon::parse($dateRange[1])->endOfDay()->format("Y-m-d H:i:s")
        ];
    }
}
