<?php

namespace DTO\Repository;

use App\DTO\Repository\AzureBlobWebhookRepositoryDTO;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobWebhookRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $lesson = Lesson::factory()->create();
        $data = [
            'model' => $lesson,
            'model_column' => 'video_path',
            'model_id' => $lesson->id,
            'blob_path' => 'path/to/blob',
        ];

        $dto = AzureBlobWebhookRepositoryDTO::fromArray($data);

        $this->assertEquals($data['model'], $dto->model);
        $this->assertEquals($data['model_column'], $dto->model_column);
        $this->assertEquals($data['model_id'], $dto->model_id);
        $this->assertEquals($data['blob_path'], $dto->blob_path);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $lesson = Lesson::factory()->create();
        $data = [
            'model' => $lesson,
            'model_column' => 'video_path',
            'model_id' => $lesson->id,
            'blob_path' => 'path/to/blob',
        ];

        $dto = AzureBlobWebhookRepositoryDTO::fromArray($data);

        $this->assertInstanceOf(Model::class, $dto->model);
        $this->assertIsString($dto->model_column);
        $this->assertIsInt($dto->model_id);
        $this->assertIsString($dto->blob_path);
    }
}
