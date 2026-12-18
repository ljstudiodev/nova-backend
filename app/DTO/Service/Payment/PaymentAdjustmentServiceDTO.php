<?php

namespace App\DTO\Service\Payment;

/**
 * Body de PATCH /dpm/payments-gwproxy/v2/payments (AdjustmentDTO).
 * Os comentários indicam o caminho no JSON.
 */
readonly class PaymentAdjustmentServiceDTO
{
    public function __construct(
        // raiz do body
        public ?string $idempotency_key,
        public ?string $request_id,

        // data
        public ?int $amount, // obrigatório; em centavos

        // data.payment
        public ?string $payment_id, // obrigatório; o payment_id da Getnet (payments.transaction_id)
        public ?string $payment_method, // obrigatório; só CREDIT_PRE_AUTHORIZATION
    ){}

    public static function fromArray(array $data): self{
        return new self(
            idempotency_key: $data['idempotency_key'] ?? null,
            request_id: $data['request_id'] ?? null,
            amount: $data['amount'] ?? null,
            payment_id: $data['payment_id'] ?? null,
            payment_method: $data['payment_method'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'idempotency_key' => $this->idempotency_key,
            'request_id' => $this->request_id,
            'data' => [
                'amount' => $this->amount,
                'payment' => [
                    'payment_id' => $this->payment_id,
                    'payment_method' => $this->payment_method,
                ],
            ],
        ];
    }
}
