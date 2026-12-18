<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\CourseNestedResource;
use App\Http\Resources\Nested\UserNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TrailResource extends JsonResource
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
            'name' => $this->name,
            'is_public' => $this->is_public,
            'created_by' => new UserNestedResource($this->creator),
            'courses' => $this->courses->map(fn ($course) => array_merge(
                (new CourseNestedResource($course))->resolve(),
                ['order' => $course->pivot->order]
            )),
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s')
        ];
    }
}
