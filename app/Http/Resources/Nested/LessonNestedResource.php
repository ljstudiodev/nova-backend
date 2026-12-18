<?php

namespace App\Http\Resources\Nested;

use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonNestedResource extends JsonResource
{
    use BuildsPublicBlobPathTrait;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        //
        return [
            'id' => $this->id,
            'name' => $this->name,
            'order' => $this->order,
            'video_path' => $this->video_path,
            'thumbnail_path' => $this->makePublicBlobPath($this->thumbnail_path),
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s'),
        ];
    }
}
