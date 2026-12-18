<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 200 de POST /dpm/payments-gwproxy/v2/payments/cancel (CancelResponseDTO).
 * A documentação não marca nenhum campo como obrigatório.
 */
readonly class PaymentCancelResponseDTO
{
    public function __construct(
        public ?string $key_cancel,
        public ?string $seller_id,
        public ?string $request_id,
        public ?string $payment_id,
        public ?string $order_id,
        public ?int $amount, // valor estornado, em centavos
        public ?int $cashout_amount, // somente cancelamento de cashout (AR)
        public ?string $currency,
        public ?string $status, // CANCELED|REFUNDED|DENIED|ERROR
        public ?string $reason_code,
        public ?string $reason_message,
        public ?string $canceled_at,
        public ?string $custom_key,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            key_cancel: $response->idempotency_key ?? null,
            seller_id: $response->seller_id ?? null,
            request_id: $response->request_id ?? null,
            payment_id: $response->payment_id ?? null,
            order_id: $response->order_id ?? null,
            amount: $response->amount ?? null,
            cashout_amount: $response->cashout_amount ?? null,
            currency: $response->currency ?? null,
            status: $response->status ?? null,
            reason_code: $response->reason_code ?? null,
            reason_message: $response->reason_message ?? null,
            canceled_at: $response->canceled_at ?? null,
            custom_key: $response->custom_key ?? null,
        );
    }

    public function toArray(): array {
        return [
            'idempotency_key' => $this->key_cancel,
            'seller_id' => $this->seller_id,
            'request_id' => $this->request_id,
            'payment_id' => $this->payment_id,
            'order_id' => $this->order_id,
            'amount' => $this->amount,
            'cashout_amount' => $this->cashout_amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'reason_code' => $this->reason_code,
            'reason_message' => $this->reason_message,
            'canceled_at' => $this->canceled_at,
            'custom_key' => $this->custom_key,
        ];
    }
}
