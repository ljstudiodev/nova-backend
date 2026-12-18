<?php

namespace App\DTO\Service\Payment;

/**
 * Body de POST /dpm/payments-gwproxy/v2/payments/capture (requestCapture).
 */
readonly class PaymentCaptureServiceDTO
{
    public function __construct(
        public ?string $idempotency_key, // obrigatório
        public ?string $payment_id, // obrigatório; o payment_id da Getnet (payments.transaction_id)
        public ?int $amount, // em centavos; igual ou menor que o autorizado
    ){}

    public static function fromArray(array $data): self{
        return new self(
            idempotency_key: $data['idempotency_key'] ?? null,
            payment_id: $data['payment_id'] ?? null,
            amount: $data['amount'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'idempotency_key' => $this->idempotency_key,
            'payment_id' => $this->payment_id,
            'amount' => $this->amount,
        ];
    }
}
