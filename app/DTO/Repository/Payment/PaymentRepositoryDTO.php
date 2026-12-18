<?php

namespace App\DTO\Repository\Payment;

use App\Enums\OrderDirection;

readonly class PaymentRepositoryDTO
{
    public function __construct(
        public ?int $id,
        public ?string $transaction_id,
        public ?string $order_id,
        public ?string $key_create_authorization,
        public ?string $key_cancel,
        public ?string $key_invoice,
        public string|array|null $status,
        public string|array|null $payment_method,
        public int|array|null $value_paid,
        public int|array|null $user_id,
        public int|array|null $course_id,
        public int|string|null $perPage,
        public ?string $orderColumn,
        public ?OrderDirection $orderDirection,
        public ?array $created_at,
        public ?array $updated_at,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            id: $data['id'] ?? null,
            transaction_id: $data['transaction_id'] ?? null,
            order_id: $data['order_id'] ?? null,
            key_create_authorization: $data['key_create_authorization'] ?? null,
            key_cancel: $data['key_cancel'] ?? null,
            key_invoice: $data['key_invoice'] ?? null,
            status: $data['status'] ?? null,
            payment_method: $data['payment_method'] ?? null,
            value_paid: $data['value_paid'] ?? null,
            user_id: $data['user_id'] ?? null,
            course_id: $data['course_id'] ?? null,
            perPage: $data['perPage'] ?? null,
            orderColumn: $data['orderColumn'] ?? null,
            orderDirection: $data['orderDirection'] ?? null,
            created_at: $data['created_at'] ?? null,
            updated_at: $data['updated_at'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'transaction_id' => $this->transaction_id,
            'order_id' => $this->order_id,
            'key_create_authorization' => $this->key_create_authorization,
            'key_cancel' => $this->key_cancel,
            'key_invoice' => $this->key_invoice,
            'status' => $this->status,
            'payment_method' => $this->payment_method,
            'value_paid' => $this->value_paid,
            'user_id' => $this->user_id,
            'course_id' => $this->course_id,
        ];
    }
}
