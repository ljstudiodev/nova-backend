<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\AzureBlobWebhookRepositoryDTO;
use App\Models\LessonAttachment;
use App\Repositories\Contracts\AzureBlobWebhookRepositoryInterface;
use Illuminate\Database\Eloquent\Model;

class AzureWebhookRepository implements AzureBlobWebhookRepositoryInterface
{
    public function __construct(){}

    public function updateAzureBlobPath(AzureBlobWebhookRepositoryDTO $dto): void
    {
        $dto->model->{$dto->model_column} = $dto->blob_path;
        $dto->model->save();
    }

    public function createAttachment(int $lessonId, string $blobPath): void
    {
        LessonAttachment::create([
            'lesson_id' => $lessonId,
            'name' => basename($blobPath),
            'file_path' => $blobPath,
        ]);
    }

    public function deleteAttachment(int $lessonId, string $blobPath): void
    {
        LessonAttachment::where('lesson_id', $lessonId)
            ->where('file_path', $blobPath)
            ->forceDelete();
    }

    public function getModelRegister(Model $model, int $id): ?Model
    {
        return $model->find($id);
    }
}
