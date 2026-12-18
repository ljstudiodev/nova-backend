<?php

namespace App\DTO\Response\Payment;

readonly class PaymentAuthResponseDTO
{
    public function __construct(
        public ?string $access_token,
        public ?string $scope,
        public ?string $token_type,
        public ?int $expires_in,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            access_token: $response->access_token ?? null,
            scope: $response->scope ?? null,
            token_type: $response->token_type ?? null,
            expires_in: $response->expires_in ?? null
        );
    }

    public function toArray(): array {
        return [
            'access_token' => $this->access_token,
            'scope' => $this->scope,
            'token_type' => $this->token_type,
            'expires_in' => $this->expires_in,
        ];
    }
}
