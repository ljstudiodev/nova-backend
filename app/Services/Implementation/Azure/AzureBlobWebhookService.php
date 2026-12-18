<?php

namespace App\Services\Implementation\Azure;

use App\DTO\Repository\AzureBlobWebhookRepositoryDTO;
use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobEventType;
use App\Enums\AzureBlobOriginRequest;
use App\Models\LessonAttachment;
use App\Repositories\Contracts\AzureBlobWebhookRepositoryInterface;
use App\Services\Contracts\Azure\AzureBlobWebhookServiceInterface;
use App\Validators\Azure\AzureBlobEventTypeValidator;
use App\Validators\Azure\AzureBlobWebhookDataValidator;

class AzureBlobWebhookService implements AzureBlobWebhookServiceInterface
{

    private AzureBlobWebhookRepositoryInterface $azureBlobWebhookRepository;
    private AzureBlobWebhookDataValidator $azureBlobWebhookDataValidator;
    private AzureBlobEventTypeValidator $azureBlobEventTypeValidator;
    public function __construct(
        AzureBlobWebhookRepositoryInterface $azureBlobWebhookRepository,
        AzureBlobWebhookDataValidator $azureBlobWebhookDataValidator,
        AzureBlobEventTypeValidator $azureBlobEventTypeValidator
    )
    {
        $this->azureBlobWebhookRepository = $azureBlobWebhookRepository;
        $this->azureBlobWebhookDataValidator = $azureBlobWebhookDataValidator;
        $this->azureBlobEventTypeValidator = $azureBlobEventTypeValidator;
    }

    /**
     * @param AzureBlobWebhookServiceDTO $dtoService
     * @return void
     */
    public function handler(AzureBlobWebhookServiceDTO $dtoService): void
    {
        $this->azureBlobEventTypeValidator->validate($dtoService);
        $this->azureBlobWebhookDataValidator->validate($dtoService);

        $model = AzureBlobOriginRequest::tryFrom($dtoService->origin_children ?? $dtoService->origin)->getModelFromOrigin();

        if (get_class($model) == LessonAttachment::class) {
            $this->handleAttachmentRelation($dtoService);
            return;
        }

        $model_column = AzureBlobDatabaseColumnAliases::tryFrom($dtoService->input_alias)->getOriginalColumnName();
        $modelRegister = $this->azureBlobWebhookRepository->getModelRegister($model, $dtoService->origin_id);

        if ($dtoService->eventType == AzureBlobEventType::BLOB_DELETED->value && !$modelRegister) {
            return;
        }

        $dtoRepository = AzureBlobWebhookRepositoryDTO::fromArray([
            'model' => $modelRegister,
            'model_column' => $model_column,
            'model_id' => $dtoService->origin_id,
            'blob_path' => $dtoService->eventType == AzureBlobEventType::BLOB_CREATED->value ? $dtoService->subject : null
        ]);

        $this->azureBlobWebhookRepository->updateAzureBlobPath($dtoRepository);
    }

    /**
     * @param AzureBlobWebhookServiceDTO $dtoService
     * @return void
     */
    private function handleAttachmentRelation(AzureBlobWebhookServiceDTO $dtoService): void
    {
        if ($dtoService->eventType == AzureBlobEventType::BLOB_CREATED->value) {
            $this->azureBlobWebhookRepository->createAttachment($dtoService->origin_id, $dtoService->subject);
            return;
        }

        $this->azureBlobWebhookRepository->deleteAttachment($dtoService->origin_id, $dtoService->subject);
    }
}
