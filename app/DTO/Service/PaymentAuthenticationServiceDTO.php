<?php

namespace App\DTO\Service;

/**
 * Entrada dos três passos do 3DS. Carrega dados do cartão: não logar nem persistir,
 * por isso não há toArray() com eles.
 */
readonly class PaymentAuthenticationServiceDTO
{
    public function __construct(
        // init
        public ?int $user_id,
        public ?int $course_id,
        public ?string $payment_method,
        public ?int $value_paid,
        public ?string $card_number,
        public ?string $card_expiration_month,
        public ?string $card_expiration_year,
        public ?string $card_security_code,
        public ?array $billing_address,
        // continue e validate
        public ?string $md,
        public ?string $token,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            user_id: $data['user_id'] ?? null,
            course_id: $data['course_id'] ?? null,
            payment_method: $data['payment_method'] ?? null,
            value_paid: $data['value_paid'] ?? null,
            card_number: $data['card_number'] ?? null,
            card_expiration_month: $data['card_expiration_month'] ?? null,
            card_expiration_year: $data['card_expiration_year'] ?? null,
            card_security_code: $data['card_security_code'] ?? null,
            billing_address: $data['billing_address'] ?? null,
            md: $data['md'] ?? null,
            token: $data['token'] ?? null,
        );
    }
}
