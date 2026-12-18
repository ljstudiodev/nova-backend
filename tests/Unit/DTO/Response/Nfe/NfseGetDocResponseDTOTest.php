<?php

namespace Tests\Unit\DTO\Response\Nfe;

use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;
use App\DTO\Response\Nfe\NfseGetDocResponseDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseGetDocResponseDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $dto = NfseGetDocResponseDTO::fromResponse((object) json_decode(json_encode(['docBin' => '%PDF-1.4 fake binary'])));

        $this->assertSame('%PDF-1.4 fake binary', $dto->docBin);
    }

    #[Test]
    public function it_implements_the_response_dto_interface()
    {
        $this->assertInstanceOf(
            NfseResponseDTOInterface::class,
            NfseGetDocResponseDTO::fromResponse((object) json_decode(json_encode(['docBin' => '%PDF-'])))
        );
    }

    #[Test]
    public function to_array_round_trips_doc_bin()
    {
        $array = NfseGetDocResponseDTO::fromResponse((object) json_decode(json_encode(['docBin' => '%PDF-binary'])))->toArray();

        $this->assertSame(['docBin' => '%PDF-binary'], $array);
    }
}
