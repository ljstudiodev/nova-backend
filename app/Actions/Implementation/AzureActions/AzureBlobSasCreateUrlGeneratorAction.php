<?php

namespace App\Actions\Implementation\AzureActions;

use App\Actions\Contracts\AzureBlobSasUrlGeneratorActionInterface;
use App\DTO\Response\AzureBlobSasResponseDTO;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\AllowedMimeTypes;
use App\Validators\Azure\AzureBlobSasGeneratorResponseValidator;
use Carbon\Carbon;
use MicrosoftAzure\Storage\Blob\BlobSharedAccessSignatureHelper;
use MicrosoftAzure\Storage\Common\Internal\Resources;

class AzureBlobSasCreateUrlGeneratorAction implements AzureBlobSasUrlGeneratorActionInterface
{
    private string $blobAccountName;
    private string $blobAccountKey;
    private string $blobAccountContainer;
    private string $blobAccountContainerPublic;
    private BlobSharedAccessSignatureHelper $blobAccess;
    private AzureBlobSasGeneratorResponseValidator $validator;
    public function __construct(AzureBlobSasGeneratorResponseValidator $validator){
        $this->blobAccountName = config('filesystems.disks.azure.name');
        $this->blobAccountKey  = config('filesystems.disks.azure.key');
        $this->blobAccountContainer   = config('filesystems.disks.azure.container');
        $this->blobAccountContainerPublic = config('filesystems.disks.azure_public.container');
        $this->blobAccess = new BlobSharedAccessSignatureHelper($this->blobAccountName, $this->blobAccountKey);
        $this->validator = $validator;
    }

    /**
     * @param AzureSasGeneratorServiceDTO $dto
     * @return AzureBlobSasResponseDTO
     * @throws \Illuminate\Validation\ValidationException
     */
    public function execute(AzureSasGeneratorServiceDTO $dto, ?int $iteration = null): AzureBlobSasResponseDTO{
        $attachmentsString = $dto->origin_children ? "/{$dto->origin_children}" : '';


        $container = in_array($dto->mime, array_merge(AllowedMimeTypes::toArrayImageMimes(), AllowedMimeTypes::toArrayIconMimes()))
            ? $this->blobAccountContainerPublic
            : $this->blobAccountContainer;

        $blobPath = "{$dto->origin}/$dto->origin_id" .
            $attachmentsString .
            "/{$dto->input_alias}_" .
            Carbon::now()->format('Y-m-d-H-i-s') . "$iteration.$dto->extension";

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
