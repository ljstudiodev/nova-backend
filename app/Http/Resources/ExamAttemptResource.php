<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\ExamNestedResource;
use App\Http\Resources\Nested\UserNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamAttemptResource extends JsonResource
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
            'exam' => new ExamNestedResource($this->exam),
            'attempt_number' => $this->attempt_number,
            'score' => $this->score,
            'passed' => $this->passed,
            'answers' => json_encode($this->answers),
            'started_at' => $this->started_at->format('d/m/Y H:i:s'),
            'completed_at' => $this->completed_at?->format('d/m/Y H:i:s'),
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s'),
        ];
    }
}
