<?php

namespace Tests\Unit\DTO\Service\Nfse;

use App\DTO\Service\Nfse\NfseServiceDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_full_array()
    {
        $data = [
            'invoice_id' => 'inv_abc123',
            'payment_id' => 10,
            'user_id' => 5,
            'status' => 'queued',
            'doc' => '52998224725',
            'name' => 'John Doe',
            'value' => 5000,
            'tax' => 2.5,
            'description' => 'Contrato de prestação de serviços',
        ];

        $dto = NfseServiceDTO::fromArray($data);

        $this->assertSame('inv_abc123', $dto->invoice_id);
        $this->assertSame(10, $dto->payment_id);
        $this->assertSame(5, $dto->user_id);
        $this->assertSame('queued', $dto->status);
        $this->assertSame('52998224725', $dto->doc);
        $this->assertSame('John Doe', $dto->name);
        $this->assertSame(5000, $dto->value);
        $this->assertSame(2.5, $dto->tax);
        $this->assertSame('Contrato de prestação de serviços', $dto->description);
    }

    #[Test]
    public function it_defaults_missing_fields_to_null()
    {
        $dto = NfseServiceDTO::fromArray(['payment_id' => 1]);

        $this->assertNull($dto->invoice_id);
        $this->assertNull($dto->status);
        $this->assertNull($dto->doc);
        $this->assertNull($dto->name);
        $this->assertNull($dto->value);
        $this->assertNull($dto->tax);
        $this->assertNull($dto->description);
    }

    #[Test]
    public function to_array_does_not_throw_and_returns_all_public_fields()
    {
        $dto = NfseServiceDTO::fromArray([
            'invoice_id' => 'inv_1',
            'payment_id' => 1,
            'status' => 'issued',
            'value' => 100,
            'tax' => 2.0,
        ]);

        $array = $dto->toArray();

        $this->assertSame('inv_1', $array['invoice_id']);
        $this->assertSame(1, $array['payment_id']);
        $this->assertSame('issued', $array['status']);
        $this->assertSame(100, $array['value']);
        $this->assertSame(2.0, $array['tax']);
        $this->assertArrayNotHasKey('chNFSe', $array);
        $this->assertArrayNotHasKey('errorCode', $array);
    }

    #[Test]
    public function it_formats_created_at_date_range()
    {
        $dto = NfseServiceDTO::fromArray([
            'created_at' => ['2026-01-01', '2026-01-31'],
        ]);

        $this->assertSame('2026-01-01 00:00:00', $dto->created_at[0]);
        $this->assertSame('2026-01-31 23:59:59', $dto->created_at[1]);
    }
}
