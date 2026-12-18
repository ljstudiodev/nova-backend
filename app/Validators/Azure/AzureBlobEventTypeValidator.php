<?php

namespace App\Validators\Azure;

use App\DTO\Service\Azure\AzureBlobWebhookServiceDTO;
use App\Enums\AzureBlobEventType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Enum;

class AzureBlobEventTypeValidator
{
    public function validate( AzureBlobWebhookServiceDTO $dto): void{
        Validator::make([
            'eventType' => $dto->eventType
        ], [
            'eventType' => [
                'required',
                'string',
                new Enum(AzureBlobEventType::class),
            ],
        ])->validate();
    }
}
