<?php

namespace DTO\Service;

use App\DTO\Service\LessonServiceDTO;
use App\Enums\OrderDirection;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
            'perPage' => 10,
            "orderColumn" => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = LessonServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['node_id'], $dto->node_id);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals(OrderDirection::tryFrom($data['orderDirection']), $dto->orderDirection);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }

    #[Test]
    public function it_creates_dto_from_array_with_only_required_fields()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
        ];

        $dto = LessonServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['node_id'], $dto->node_id);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
            'perPage' => 10,
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];
        $dto = LessonServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->node_id, $array['node_id']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
            'perPage' => 10,
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];

        $dto = LessonServiceDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsInt($dto->node_id);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = LessonServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
