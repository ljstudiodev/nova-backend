<?php

namespace App\DTO\Service\Payment;

readonly class PaymentCancelServiceDTO
{
    public function __construct(
        public ?string $idempotency_key,
        public ?string $transaction_id,
        public ?string $payment_method,
        public ?int $amount
    ){}

    public static function fromArray(array $data): self{
        return new self(
            idempotency_key: $data['idempotency_key'] ?? null,
            transaction_id: $data['transaction_id'] ?? null,
            payment_method: $data['payment_method'] ?? null,
            amount: $data['amount'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'idempotency_key' => $this->idempotency_key,
            'payment_id' => $this->transaction_id,
            'payment_method' => $this->payment_method,
            'amount' => $this->amount
        ];
    }
}
