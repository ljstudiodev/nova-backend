<?php

namespace App\Validators\Azure;

use App\DTO\Service\Azure\AzureSasGeneratorServiceDTO;
use App\Enums\AzureBlobOriginRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AzureSasOriginValidator
{
    public function validate(AzureSasGeneratorServiceDTO $dto): void{
        Validator::make(['origin' => $dto->origin], ['origin' => [
            'string',
            'required',
            Rule::in(AzureBlobOriginRequest::toArray())
        ]])->validate();
    }
}
