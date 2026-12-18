<?php

namespace App\Http\Resources;

use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EntityResource extends JsonResource
{
    use BuildsPublicBlobPathTrait;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'logo_path' => $this->makePublicBlobPath($this->logo),
            'dominant_color' => $this->dominant_color,
            'secondary_color' => $this->secondary_color,
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s'),
        ];
    }
}
