<?php

namespace Tests\Unit\DTO\Response\Nfe;

use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;
use App\DTO\Response\Nfe\NfseCheckResponseDTO;
use App\Enums\NfseStatus;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseCheckResponseDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_full_array()
    {
        $emittedAt = '2026-03-12T19:00:00Z';

        $dto = NfseCheckResponseDTO::fromResponse((object) json_decode(json_encode([
            'status' => NfseStatus::ISSUED->value,
            'chNFSe' => '4321000001234',
            'numeroNfe' => '00001',
            'emittedAt' => $emittedAt,
            'ambiente' => 'production',
            'pdfUrl' => 'https://example.com/nfse.pdf',
            'xmlUrl' => 'https://example.com/nfse.xml',
            'documentsCached' => 'true',
            'errorCode' => null,
            'errorMessage' => null,
            'errors' => null,
            'canceledAt' => null,
            'cancelXmlUrl' => null,
        ])));

        $this->assertSame(NfseStatus::ISSUED, $dto->status);
        $this->assertSame('4321000001234', $dto->chNFSe);
        $this->assertSame('00001', $dto->numeroNfe);
        $this->assertSame($emittedAt, $dto->emittedAt);
        $this->assertSame('production', $dto->ambiente);
        $this->assertSame('https://example.com/nfse.pdf', $dto->pdfUrl);
    }

    #[Test]
    public function it_defaults_optional_fields_to_null()
    {
        $dto = NfseCheckResponseDTO::fromResponse((object) json_decode(json_encode([])));

        $this->assertNull($dto->status);
        $this->assertNull($dto->chNFSe);
        $this->assertNull($dto->numeroNfe);
        $this->assertNull($dto->pdfUrl);
        $this->assertNull($dto->errorCode);
    }

    #[Test]
    public function it_implements_the_response_dto_interface()
    {
        $this->assertInstanceOf(NfseResponseDTOInterface::class, NfseCheckResponseDTO::fromResponse((object) json_decode(json_encode([]))));
    }

    #[Test]
    public function to_array_round_trips_all_fields()
    {
        $data = [
            'status' => NfseStatus::ERROR->value,
            'errorCode' => 'ERR_001',
            'errorMessage' => 'Falha ao processar',
        ];

        $array = NfseCheckResponseDTO::fromResponse((object) json_decode(json_encode($data)))->toArray();

        $this->assertSame(NfseStatus::ERROR, $array['status']);
        $this->assertSame('ERR_001', $array['errorCode']);
        $this->assertSame('Falha ao processar', $array['errorMessage']);
    }
}
