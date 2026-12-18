<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\EntityNestedResource;
use App\Http\Resources\Nested\UserNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PreferenceResource extends JsonResource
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
            'user' => new UserNestedResource($this->user),
            'entity' => $this->entity ? new EntityNestedResource($this->entity): null,
            'training_type' => $this->training_type,
            'extras' => $this->extras,
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s')
        ];
    }
}
