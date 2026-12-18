<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AzureBlobSasResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'responseUrl' => $this->responseUrl,
            'blobPath' => $this->blobPath,
            'expiresAt' => $this->expiresAt
        ];
    }
}
