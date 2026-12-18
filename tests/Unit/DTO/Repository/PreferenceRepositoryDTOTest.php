<?php

namespace DTO\Repository;

use App\DTO\Repository\Preference\PreferenceRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\TrainingTypes;
use App\Models\Entity;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PreferenceRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'entity_id' => Entity::factory()->create()->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
            'extras' => 'description',
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = PreferenceRepositoryDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['entity_id'], $dto->entity_id);
        $this->assertEquals($data['training_type'], $dto->training_type);
        $this->assertEquals($data['extras'], $dto->extras);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'entity_id' => Entity::factory()->create()->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
            'extras' => 'description',
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = PreferenceRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->user_id, $array['user_id']);
        $this->assertEquals($dto->entity_id, $array['entity_id']);
        $this->assertEquals($dto->training_type, $array['training_type']);
        $this->assertEquals($dto->extras, $array['extras']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'entity_id' => Entity::factory()->create()->id,
            'training_type' => TrainingTypes::TECHNICAL->value,
            'extras' => 'description',
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = PreferenceRepositoryDTO::fromArray($data);

        $this->assertIsInt($dto->user_id);
        $this->assertIsInt($dto->entity_id);
        $this->assertIsString($dto->training_type);
        $this->assertIsString($dto->extras);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = PreferenceRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
