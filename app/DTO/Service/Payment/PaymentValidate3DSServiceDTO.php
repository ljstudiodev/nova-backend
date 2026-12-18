<?php

namespace App\DTO\Service\Payment;

/** Body de POST /dpm/security-gwproxy/v2/validations (ValidationsDTO). */
readonly class PaymentValidate3DSServiceDTO
{
    public function __construct(
        public ?string $token,
    ){}

    public static function fromArray(array $data): self{
        return new self(
            token: $data['token'] ?? null,
        );
    }

    public function toArray(): array{
        return [
            'token' => $this->token,
        ];
    }
}
