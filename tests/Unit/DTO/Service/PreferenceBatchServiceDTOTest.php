<?php

namespace Tests\Unit\DTO\Service;

use App\DTO\Service\Preference\PreferenceBatchServiceDTO;
use App\Enums\TrainingTypes;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreferenceBatchServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => 1,
            'training_types' => [TrainingTypes::TECHNICAL->value, TrainingTypes::FINANCIAL->value],
            'entity_ids' => [1, 2, 3],
        ];

        $dto = PreferenceBatchServiceDTO::fromArray($data);

        $this->assertInstanceOf(PreferenceBatchServiceDTO::class, $dto);
        $this->assertEquals(1, $dto->user_id);
        $this->assertEquals($data['training_types'], $dto->training_types);
        $this->assertEquals($data['entity_ids'], $dto->entity_ids);
    }

    #[Test]
    public function it_creates_dto_from_array_with_only_training_types()
    {
        $data = [
            'user_id' => 1,
            'training_types' => [TrainingTypes::MARKETING->value],
        ];

        $dto = PreferenceBatchServiceDTO::fromArray($data);

        $this->assertEquals(1, $dto->user_id);
        $this->assertEquals([TrainingTypes::MARKETING->value], $dto->training_types);
        $this->assertEquals([], $dto->entity_ids);
    }

    #[Test]
    public function it_creates_dto_from_array_with_only_entity_ids()
    {
        $data = [
            'user_id' => 1,
            'entity_ids' => [5, 10],
        ];

        $dto = PreferenceBatchServiceDTO::fromArray($data);

        $this->assertEquals(1, $dto->user_id);
        $this->assertEquals([], $dto->training_types);
        $this->assertEquals([5, 10], $dto->entity_ids);
    }

    #[Test]
    public function it_converts_to_array()
    {
        $data = [
            'user_id' => 2,
            'training_types' => [TrainingTypes::COMMERCIAL->value],
            'entity_ids' => [1],
        ];

        $dto = PreferenceBatchServiceDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('user_id', $array);
        $this->assertArrayHasKey('training_types', $array);
        $this->assertArrayHasKey('entity_ids', $array);
        $this->assertEquals(2, $array['user_id']);
        $this->assertEquals([TrainingTypes::COMMERCIAL->value], $array['training_types']);
        $this->assertEquals([1], $array['entity_ids']);
    }

    #[Test]
    public function it_is_readonly()
    {
        $dto = PreferenceBatchServiceDTO::fromArray([
            'user_id' => 1,
            'training_types' => [],
            'entity_ids' => [],
        ]);

        $reflection = new \ReflectionClass($dto);
        $this->assertTrue($reflection->isReadOnly());
    }

    #[Test]
    public function it_handles_empty_arrays()
    {
        $data = [
            'user_id' => 1,
            'training_types' => [],
            'entity_ids' => [],
        ];

        $dto = PreferenceBatchServiceDTO::fromArray($data);

        $this->assertIsArray($dto->training_types);
        $this->assertIsArray($dto->entity_ids);
        $this->assertEmpty($dto->training_types);
        $this->assertEmpty($dto->entity_ids);
    }
}
