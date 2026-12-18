<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\UserNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiExceptionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => $this->user ? new UserNestedResource($this->user) : null,
            'ip' => $this->ip ?? null,
            'type' => $this->type,
            'message' => $this->message,
            'error' => $this->error ?? null,
            'code' => $this->code ?? null,
            'method' => $this->method ?? null,
            'request' => $this->request ?? null,
        ];
    }
}
