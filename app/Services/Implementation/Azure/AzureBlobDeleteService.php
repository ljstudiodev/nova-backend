<?php

namespace App\Services\Implementation\Azure;

use App\DTO\Service\Azure\AzureBlobDeleteServiceDTO;
use App\Services\Contracts\Azure\AzureBlobDeleteServiceInterface;
use App\Validators\Azure\AzureBlobDeleteValidator;
use Illuminate\Support\Facades\Storage;

class AzureBlobDeleteService implements AzureBlobDeleteServiceInterface
{
    private AzureBlobDeleteValidator $validator;
    public function __construct(AzureBlobDeleteValidator $validator){
        $this->validator = $validator;
    }

    public function handler(AzureBlobDeleteServiceDTO $dtoService): void
    {
        $this->validator->validate($dtoService);
        Storage::disk($dtoService->disk)->delete($dtoService->blobPath);
    }
}
