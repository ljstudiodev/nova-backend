<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\AchievementNestedResource;
use App\Http\Resources\Nested\CourseNestedResource;
use App\Http\Resources\Nested\ExamNestedResource;
use App\Http\Resources\Nested\TrailNestedResource;
use App\Http\Resources\Nested\TrainingNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AchievementCriteriaResource extends JsonResource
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
            'achievement' => new AchievementNestedResource($this->achievement),
            'metric' => $this->metric,
            'target_value' => $this->target_value,
            'course' => $this->course ? new CourseNestedResource($this->course) : null,
            'trail' => $this->trail ? new TrailNestedResource($this->trail) : null,
            'training' => $this->training ? new TrainingNestedResource($this->training) : null,
            'exam' => $this->exam ? new ExamNestedResource($this->exam) : null,
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
