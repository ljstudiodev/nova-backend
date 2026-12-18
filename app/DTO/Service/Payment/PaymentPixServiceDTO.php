<?php

namespace App\DTO\Service\Payment;

/**
 * Body de POST /dpm/payments-gwproxy/v2/payments/qrcode/pix (PixDTO). Diferente dos demais, os campos ficam na raiz.
 */
readonly class PaymentPixServiceDTO
{
    public function __construct(
        public ?int $amount, // obrigatório; em centavos
        public ?string $currency, // obrigatório
        public ?string $customer_id, // obrigatório; identificador do comprador no nosso sistema
        public ?string $order_id,
        public ?string $idempotency_key,
        public ?array $additional_data = null, // data.additional_data (split, device, customer...); não usamos hoje
    ){}

    public static function fromArray(array $data): self{
        return new self(
            amount: $data['amount'] ?? null,
            currency: $data['currency'] ?? null,
            customer_id: $data['customer_id'] ?? null,
            order_id: $data['order_id'] ?? null,
            idempotency_key: $data['idempotency_key'] ?? null,
            additional_data: $data['additional_data'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'amount' => $this->amount,
            'currency' => $this->currency,
            'customer_id' => $this->customer_id,
            'order_id' => $this->order_id,
            'idempotency_key' => $this->idempotency_key,
            'data' => [
                'additional_data' => $this->additional_data,
            ],
        ];
    }
}
