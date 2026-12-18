<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\CourseNestedResource;
use App\Http\Resources\Nested\ExamNestedResource;
use App\Http\Resources\Nested\NodeNestedResource;
use App\Http\Resources\Nested\TrainingNestedResource;
use App\Http\Resources\Nested\UserNestedResource;
use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    use BuildsPublicBlobPathTrait;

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
            'dependency' => $this->dependency ? new CourseNestedResource($this->dependency) : null,
            'training' => new TrainingNestedResource($this->training),
            'nodes' => NodeNestedResource::collection($this->nodes),
            'exam' => $this->examActive ? new ExamNestedResource($this->examActive) : null,
            'lessons_count' => $this->whenCounted('lessons'),
            'created_by' => new UserNestedResource($this->created_by_user),
            'instructor' => new UserNestedResource($this->instructor),
            'supervisor' => new UserNestedResource($this->supervisor),
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s'),
        ];
    }
}
