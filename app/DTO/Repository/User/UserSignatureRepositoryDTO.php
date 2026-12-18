<?php

namespace App\DTO\Repository\User;

readonly class UserSignatureRepositoryDTO
{
    public function __construct(
        public string $signature
    ){}

    public static function fromArray(array $data){
        return new self(
            signature: $data["signature"]
        );
    }
}
