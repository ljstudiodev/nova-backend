<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\AzureBlobWebhookRepositoryDTO;
use Illuminate\Database\Eloquent\Model;

interface AzureBlobWebhookRepositoryInterface
{
    public function updateAzureBlobPath(AzureBlobWebhookRepositoryDTO $dto): void;
    public function createAttachment(int $lessonId, string $blobPath): void;
    public function deleteAttachment(int $lessonId, string $blobPath): void;
    public function getModelRegister(Model $model, int $id): ?Model;
}
