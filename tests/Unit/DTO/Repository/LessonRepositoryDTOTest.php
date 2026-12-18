<?php

namespace DTO\Repository;

use App\DTO\Repository\Lesson\LessonRepositoryDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = LessonRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['node_id'], $dto->node_id);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_creates_dto_from_array_with_only_required_fields()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
        ];

        $dto = LessonRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['node_id'], $dto->node_id);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_creates_dto_from_array_with_is_to_validate_true_and_validate_video_path_false()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
        ];

        $dto = LessonRepositoryDTO::fromArray($data);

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
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = LessonRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->node_id, $array['node_id']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = LessonRepositoryDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsInt($dto->node_id);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $data = [
            'name' => 'Test Lesson',
            'node_id' => 1,
            'perPage' => 'all',
        ];

        $dto = LessonRepositoryDTO::fromArray($data);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }


    #[Test]
    public function it_has_no_video_path_because_it_is_only_written_by_the_azure_webhook()
    {
        $dto = LessonRepositoryDTO::fromArray([
            'name' => 'Test Lesson',
            'node_id' => 1,
            'video_path' => 'https://vimeo/url',
            'thumbnail_path' => 'https://vimeo/thumb',
        ]);

        $this->assertFalse(property_exists($dto, 'video_path'));
        $this->assertFalse(property_exists($dto, 'thumbnail_path'));
        $this->assertArrayNotHasKey('video_path', $dto->toArray());
        $this->assertArrayNotHasKey('thumbnail_path', $dto->toArray());
    }
}
