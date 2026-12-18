<?php

namespace DTO\Repository;

use App\DTO\Repository\TrainingRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\TrainingTypes;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrainingRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_name()
    {
        $data = [
            "name" => 'Test Training',
            "training_type" => TrainingTypes::COMMERCIAL->value,
            "entity_id" => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = TrainingRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['training_type'], $dto->training_type);
        $this->assertEquals($data['entity_id'], $dto->entity_id);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_creates_dto_with_only_required_fields(){
        $data = [
            "name" => 'Test Training',
            "training_type" => TrainingTypes::COMMERCIAL->value,
            "entity_id" => 1,
        ];

        $dto = TrainingRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['training_type'], $dto->training_type);
        $this->assertEquals($data['entity_id'], $dto->entity_id);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            "name" => 'Test Training',
            "training_type" => TrainingTypes::COMMERCIAL->value,
            "entity_id" => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = TrainingRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('name', $array);
        $this->assertEquals($dto->name, $array['name']);
    }

    #[Test]
    public function it_validates_correct_data_type()
    {
        $data = [
            "name" => 'Test Training',
            "training_type" => TrainingTypes::COMMERCIAL->value,
            "entity_id" => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = TrainingRepositoryDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsString($dto->training_type);
        $this->assertIsInt($dto->entity_id);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = TrainingRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
