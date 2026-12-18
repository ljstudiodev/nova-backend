<?php

namespace App\Actions\Contracts;

use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;

interface AzureBlobSubjectParserActionInterface
{
    public function execute(array $data): AzureBlobWebhookServiceDTO;
}
