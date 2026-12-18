<?php

namespace App\Services\Contracts\Azure;

use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;

interface AzureBlobWebhookServiceInterface
{
    public function handler(AzureBlobWebhookServiceDTO $dtoService): void;
}
