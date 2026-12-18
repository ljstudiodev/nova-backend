<?php

namespace App\Services\Contracts\Azure;

use App\DTO\Response\AzureBlobSasResponseDTO;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use Illuminate\Support\Collection;

interface AzureBlobSasGeneratorServiceInterface
{
    public function validateBeforeUploadAttachment(AzureSasGeneratorServiceDTO $dto): Collection;
    public function validateBeforeUploadVideo(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO;
    public function validateBeforeUploadVideoIntro(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO;
    public function validateBeforeUploadImage(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO;
    public function validateBeforeUploadIcon(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO;
    public function validateBeforeReadBlob(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO;
    public function validateBeforeDeleteBlob(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO;
}
