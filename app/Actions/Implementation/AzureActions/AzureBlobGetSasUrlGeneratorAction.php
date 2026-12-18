<?php

namespace App\Actions\Implementation\AzureActions;

use App\Actions\Contracts\AzureBlobSasUrlGeneratorActionInterface;
use App\DTO\Response\AzureBlobSasResponseDTO;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobOriginRequest;
use App\Repositories\Contracts\AzureBlobWebhookRepositoryInterface;
use App\Validators\Azure\AzureBlobSasGeneratorResponseValidator;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Str;
use MicrosoftAzure\Storage\Blob\BlobSharedAccessSignatureHelper;
use MicrosoftAzure\Storage\Common\Internal\Resources;

class AzureBlobGetSasUrlGeneratorAction implements AzureBlobSasUrlGeneratorActionInterface
{
    private string $blobAccountName;
    private string $blobAccountKey;
    private string $blobAccountContainer;
    private string $blobAccountContainerPublic;
    private BlobSharedAccessSignatureHelper $blobAccess;
    private AzureBlobWebhookRepositoryInterface $azureBlobWebhookRepository;
    private AzureBlobSasGeneratorResponseValidator $validator;
    public function __construct(
        AzureBlobWebhookRepositoryInterface $azureBlobWebhookRepository,
        AzureBlobSasGeneratorResponseValidator $validator
    ){
        $this->blobAccountName = config('filesystems.disks.azure.name');
        $this->blobAccountKey  = config('filesystems.disks.azure.key');
        $this->blobAccountContainer   = config('filesystems.disks.azure.container');
        $this->blobAccountContainerPublic = config('filesystems.disks.azure_public.container');
        $this->blobAccess = new BlobSharedAccessSignatureHelper($this->blobAccountName, $this->blobAccountKey);
        $this->azureBlobWebhookRepository = $azureBlobWebhookRepository;
        $this->validator = $validator;
    }

    public function execute(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO{
        $model = AzureBlobOriginRequest::from($dto->origin)->getModelFromOrigin();
        $record = $this->azureBlobWebhookRepository->getModelRegister($model, $dto->origin_id);

        $column = AzureBlobDatabaseColumnAliases::from($dto->input_alias)->getOriginalColumnName();
        $storedValue = $record?->{$column} ?? '';

        $path = parse_url($storedValue, PHP_URL_PATH) ?? $storedValue;

        $container = collect([$this->blobAccountContainerPublic, $this->blobAccountContainer])
            ->first(fn ($c) => Str::contains($path, "/{$c}/blobs/"));

        if ($container === null){
            throw new ModelNotFoundException('Container not found.');
        }

        $needle = "/{$container}/blobs/";

        $blobPath = ltrim(Str::after($path, $needle), '/');

        $expectedPrefix = $dto->origin === AzureBlobOriginRequest::LESSON_ATTACHMENTS->value
            ? "lessons/{$record->lesson_id}/"
            : "{$dto->origin}/{$dto->origin_id}/";

        if (!Str::startsWith($blobPath, $expectedPrefix)) {
            throw new ModelNotFoundException('Blob does not belong to this record.');
        }

        $sasToken = $this->blobAccess->generateBlobServiceSharedAccessSignatureToken(
            Resources::RESOURCE_TYPE_BLOB,
            "$container/$blobPath",
            $dto->sas_permission,
            Carbon::now()->addHour(),
            Carbon::now()
        ) ?? '';

        $dtoResponse = AzureBlobSasResponseDTO::fromArray([
            'responseUrl' => "https://$this->blobAccountName.blob.core.windows.net/$container/$blobPath?$sasToken",
            'blobPath' => $blobPath,
            'sasToken' => $sasToken,
            'expiresAt' => Carbon::now()->addHour()
        ]);

        $this->validator->validate($dtoResponse);

        return $dtoResponse;
    }
}
