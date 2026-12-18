<?php

namespace App\Http\Resources\Nested;

use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseNestedResource extends JsonResource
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
            'price' => $this->price,
            'workload' => $this->workload,
            'thumbnail_path' => $this->makePublicBlobPath($this->thumbnail_path),
            'video_path' => $this->video_path,
            'certificate_validity_months' => $this->certificate_validity_months,
            'course_dependency_id' => $this->course_dependency_id,
            'training_id' => $this->training_id,
            'created_by' => $this->created_by,
            'instructor_id' => $this->instructor_id,
            'supervisor_id' => $this->supervisor_id,
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s'),
        ];
    }
}
