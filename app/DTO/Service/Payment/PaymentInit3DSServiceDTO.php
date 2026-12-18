<?php

namespace App\DTO\Service\Payment;

/**
 * Body de POST /dpm/security-gwproxy/v2/enrolments-initial (EnrolmentsInitialDTO).
 * Carrega dados do cartão: não logar nem persistir.
 */
readonly class PaymentInit3DSServiceDTO
{
    public function __construct(
        public ?string $currency,
        public ?string $md, // identificador nosso para casar a resposta do enrolment
        public ?string $term_url, // para onde o cliente volta após o desafio
        public ?int $amount, // em centavos
        public ?array $payment_method, // number_token, security_code, expiration_month, expiration_year
        public ?string $description,
        public ?string $operation, // CREDIT ou DEBIT
        public ?array $extra_fields = null, // billing_address, shipping_address, data_only
    ){}

    public static function fromArray(array $data): self{
        return new self(
            currency: $data['currency'] ?? null,
            md: $data['md'] ?? null,
            term_url: $data['term_url'] ?? null,
            amount: $data['amount'] ?? null,
            payment_method: $data['payment_method'] ?? null,
            description: $data['description'] ?? null,
            operation: $data['operation'] ?? null,
            extra_fields: $data['extra_fields'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'currency' => $this->currency,
            'md' => $this->md,
            'term_url' => $this->term_url,
            'amount' => $this->amount,
            'payment_method' => $this->payment_method,
            'description' => $this->description,
            'operation' => $this->operation,
            'extra_fields' => $this->extra_fields,
        ];
    }
}
