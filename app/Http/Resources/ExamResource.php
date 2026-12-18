<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\CourseNestedResource;
use App\Http\Resources\Nested\ExamAttemptNestedResource;
use App\Http\Resources\Nested\ExamQuestionNestedResource;
use App\Http\Resources\Nested\NodeNestedResource;
use App\Http\Resources\Nested\UserNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamResource extends JsonResource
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
            'description' => $this->description,
            'created_by' => new UserNestedResource($this->createdBy),
            'node' => $this->node ? new NodeNestedResource($this->node) : null,
            'course' => $this->course ? new CourseNestedResource($this->course) : null,
            'examQuestion' => ExamQuestionNestedResource::collection($this->examQuestions),
            'examAttempts' => ExamAttemptNestedResource::collection(
                $this->examAttempts
                    ->filter(fn ($attempt) => $request->user()?->can('show', $attempt))
                    ->values()
            ),
            'duration_minutes' => $this->duration_minutes,
            'passing_score' => $this->passing_score,
            'max_attempts' => $this->max_attempts,
            'is_active' => $this->is_active,
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s'),
        ];
    }
}
