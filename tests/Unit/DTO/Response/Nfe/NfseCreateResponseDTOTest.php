<?php

namespace Tests\Unit\DTO\Response\Nfe;

use App\DTO\Response\Nfe\Contract\NfseResponseDTOInterface;
use App\DTO\Response\Nfe\NfseCreateResponseDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseCreateResponseDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $dto = NfseCreateResponseDTO::fromResponse((object) json_decode(json_encode([
            'queued' => true,
            'invoiceId' => 'inv_abc123',
            'status' => 'queued',
        ])));

        $this->assertTrue($dto->queued);
        $this->assertSame('inv_abc123', $dto->invoice_id);
        $this->assertSame('queued', $dto->status);
    }

    #[Test]
    public function it_implements_the_response_dto_interface()
    {
        $dto = NfseCreateResponseDTO::fromResponse((object) json_decode(json_encode([
            'queued' => true,
            'invoiceId' => 'inv_1',
            'status' => 'queued',
        ])));

        $this->assertInstanceOf(NfseResponseDTOInterface::class, $dto);
    }

    #[Test]
    public function to_array_uses_snake_case_invoice_id_key()
    {
        $array = NfseCreateResponseDTO::fromResponse((object) json_decode(json_encode([
            'queued' => false,
            'invoiceId' => 'inv_1',
            'status' => 'error',
        ])))->toArray();

        $this->assertArrayHasKey('invoice_id', $array);
        $this->assertArrayNotHasKey('invoiceId', $array);
        $this->assertSame('inv_1', $array['invoice_id']);
    }
}
