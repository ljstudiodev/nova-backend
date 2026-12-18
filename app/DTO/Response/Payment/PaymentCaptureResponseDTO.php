<?php

namespace App\DTO\Response\Payment;

/**
 * Resposta 200 de POST /dpm/payments-gwproxy/v2/payments/capture (paymentCaptureResponse).
 * A documentação não marca nenhum campo como obrigatório.
 */
readonly class PaymentCaptureResponseDTO
{
    public function __construct(
        public ?string $key_capture,
        public ?string $seller_id,
        public ?string $payment_id,
        public ?string $order_id,
        public ?int $amount, // em centavos
        public ?string $currency,
        public ?string $status, // CAPTURED\DENIED\ERROR
        public ?string $reason_code,
        public ?string $reason_message,
        public ?string $captured_at,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            key_capture: $response->idempotency_key ?? null,
            seller_id: $response->seller_id ?? null,
            payment_id: $response->payment_id ?? null,
            order_id: $response->order_id ?? null,
            amount: $response->amount ?? null,
            currency: $response->currency ?? null,
            status: $response->status ?? null,
            reason_code: $response->reason_code ?? null,
            reason_message: $response->reason_message ?? null,
            captured_at: $response->captured_at ?? null,
        );
    }

    public function toArray(): array{
        return [
            'idempotency_key' => $this->key_capture,
            'seller_id' => $this->seller_id,
            'payment_id' => $this->payment_id,
            'order_id' => $this->order_id,
            'amount' => $this->amount,
            'currency' => $this->currency,
            'status' => $this->status,
            'reason_code' => $this->reason_code,
            'reason_message' => $this->reason_message,
            'captured_at' => $this->captured_at,
        ];
    }
}
