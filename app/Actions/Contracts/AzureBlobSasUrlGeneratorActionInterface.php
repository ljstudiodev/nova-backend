<?php

namespace App\Actions\Contracts;

use App\DTO\Response\AzureBlobSasResponseDTO;
use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;

interface AzureBlobSasUrlGeneratorActionInterface
{
    public function execute(AzureSasGeneratorServiceDTO $dto): AzureBlobSasResponseDTO;
}
