<?php

namespace App\DTO\Response\Nfe;

use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;

readonly class NfseGetDocResponseDTO implements NfseResponseDTOInterface
{
    public function __construct(
        public string $docBin,
    ){}

    public static function fromResponse(\stdClass $response): self{
        return new self(
            docBin: $response->docBin,
        );
    }

    public function toArray(): array{
        return [
            'docBin' => $this->docBin,
        ];
    }
}
