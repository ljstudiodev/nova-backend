<?php

namespace App\Http\Resources;

use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MostAcquiredCoursesResource extends JsonResource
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
            'thumbnail_path' => self::makePublicBlobPath($this->thumbnail_path),
            'courses_acquired' => $this->courses_acquired
        ];
    }
}
