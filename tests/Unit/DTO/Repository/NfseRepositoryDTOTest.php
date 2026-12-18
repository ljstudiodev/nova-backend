<?php

namespace Tests\Unit\DTO\Repository;

use App\DTO\Repository\NfseRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NfseRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array()
    {
        $dto = NfseRepositoryDTO::fromArray([
            'invoice_id' => 'inv_abc123',
            'payment_id' => 10,
            'user_id' => 5,
            'status' => 'issued',
        ]);

        $this->assertSame('inv_abc123', $dto->invoice_id);
        $this->assertSame(10, $dto->payment_id);
        $this->assertSame(5, $dto->user_id);
        $this->assertSame('issued', $dto->status);
    }

    #[Test]
    public function it_defaults_missing_optional_fields_to_null()
    {
        $dto = NfseRepositoryDTO::fromArray([]);

        $this->assertNull($dto->invoice_id);
        $this->assertNull($dto->payment_id);
        $this->assertNull($dto->user_id);
        $this->assertNull($dto->status);
    }

    #[Test]
    public function it_accepts_array_of_payment_ids_for_filtering()
    {
        $dto = NfseRepositoryDTO::fromArray(['payment_id' => [1, 2, 3]]);

        $this->assertSame([1, 2, 3], $dto->payment_id);
    }

    #[Test]
    public function to_array_only_exposes_persistable_fields()
    {
        $dto = NfseRepositoryDTO::fromArray([
            'invoice_id' => 'inv_1',
            'payment_id' => 1,
            'user_id' => 9,
            'status' => 'queued',
            'perPage' => 10,
        ]);

        $array = $dto->toArray();

        $this->assertSame([
            'invoice_id' => 'inv_1',
            'payment_id' => 1,
            'user_id' => 9,
            'status' => 'queued',
        ], $array);
    }
}
