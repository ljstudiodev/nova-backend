<?php

namespace App\Validators\Azure;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;
use Illuminate\Support\Facades\Validator;

class AzureBlobDeleteValidator
{
    public function validate(AzureBlobDeleteServiceDTO $dto): void{
        Validator::make([
            'blobPath' => $dto->blobPath
        ], [
            'blobPath' => [
                'required',
                'string',
            ],
        ])->validate();
    }
}
