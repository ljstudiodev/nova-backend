<?php

namespace App\Services\Contracts\Azure;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;

interface AzureBlobDeleteServiceInterface
{
    public function handler(AzureBlobDeleteServiceDTO $dtoService): void;
}
