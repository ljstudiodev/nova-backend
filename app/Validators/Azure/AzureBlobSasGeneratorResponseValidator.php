<?php

namespace App\Validators\Azure;

use App\DTO\Response\AzureBlobSasResponseDTO;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AzureBlobSasGeneratorResponseValidator
{
    /**
     * @throws ValidationException
     */
    public function validate(AzureBlobSasResponseDTO $dto){
        Validator::make($dto->toArray(), [
            'responseUrl' => 'required|string',
            'blobPath' => 'required|string',
            'sasToken' => 'sometimes|nullable|string',
            'expiresAt' => 'sometimes|nullable|date'
        ])->validate();
    }
}
