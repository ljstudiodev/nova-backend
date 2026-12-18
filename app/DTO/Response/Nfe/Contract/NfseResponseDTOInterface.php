<?php

namespace App\DTO\Response\Nfe\Contract;

interface NfseResponseDTOInterface
{
    public static function fromResponse(\stdClass $response): self;
    public function toArray(): array;
}
