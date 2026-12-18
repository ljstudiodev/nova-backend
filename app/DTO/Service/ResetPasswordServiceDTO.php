<?php

namespace App\DTO\Service;

readonly class ResetPasswordServiceDTO
{
    public function __construct(
        public ?string $token,
        public string $email,
        public ?string $password,
        public ?string $password_confirmation
    ){}

    public static function fromArray(array $data): self{
        return new self(
            token: $data['token'] ?? null,
            email: $data['email'],
            password: $data['password'] ?? null,
            password_confirmation: $data['password_confirmation'] ?? null
        );
    }

    public function toArray(): array{
        return [
            'email' => $this->email,
            'password' => $this->password,
            'token' => $this->token,
            'password_confirmation' => $this->password_confirmation
        ];
    }
}
