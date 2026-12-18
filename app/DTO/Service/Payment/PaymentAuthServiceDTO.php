<?php

namespace App\DTO\Service\Payment;

use App\Enums\Payment\PaymentGrantType;

readonly class PaymentAuthServiceDTO
{
    public function __construct(
        public ?PaymentGrantType $grant_type,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            grant_type: $data['grant_type'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'grant_type' => $this->grant_type?->value
        ];
    }
}
