<?php

namespace App\Http\Resources;

use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicCourseNestedResource extends JsonResource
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
            'training' => $this->training?->name,
            'entity' => $this->training?->entity?->name,
            'exam' => $this->examActive?->is_active ? $this->examActive?->name : null,
            'created_by_name' => $this->created_by_user?->name,
            'instructor_name' => $this->instructor?->name,
            'supervisor_name' => $this->supervisor?->name,
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s'),
        ];
    }
}
