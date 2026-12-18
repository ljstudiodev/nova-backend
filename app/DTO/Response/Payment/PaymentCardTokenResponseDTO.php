<?php

namespace App\DTO\Response\Payment;

readonly class PaymentCardTokenResponseDTO
{
    public function __construct(
        public ?string $number_token,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(number_token: $response->number_token ?? null);
    }

    public function toArray(): array{
        return ['number_token' => $this->number_token];
    }
}
