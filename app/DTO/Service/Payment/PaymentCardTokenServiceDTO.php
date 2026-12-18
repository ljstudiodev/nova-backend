<?php

namespace App\DTO\Service\Payment;

/** Body de POST /dpm/cofre-gw-proxy/v1/tokens/card. Carrega o número do cartão: não logar nem persistir. */
readonly class PaymentCardTokenServiceDTO
{
    public function __construct(
        public ?string $card_number,
        public ?string $customer_id,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            card_number: $data['card_number'] ?? null,
            customer_id: $data['customer_id'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'card_number' => $this->card_number,
            'customer_id' => $this->customer_id,
        ];
    }
}
