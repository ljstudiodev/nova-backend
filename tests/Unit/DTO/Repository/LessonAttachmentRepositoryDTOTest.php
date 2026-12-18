<?php

namespace DTO\Repository;

use App\DTO\Repository\Lesson\LessonAttachmentRepositoryDTO;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonAttachmentRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'Test Lesson',
            'file_path' => 'storage/path/to/attachment',
        ];

        $dto = LessonAttachmentRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['file_path'], $dto->file_path);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'Test Lesson',
            'file_path' => 'storage/path/to/attachment',
        ];

        $dto = LessonAttachmentRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['file_path'], $dto->file_path);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->file_path, $array['file_path']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Test Lesson',
            'file_path' => 'storage/path/to/attachment',
        ];

        $dto = LessonAttachmentRepositoryDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsString($dto->file_path);
    }
}
