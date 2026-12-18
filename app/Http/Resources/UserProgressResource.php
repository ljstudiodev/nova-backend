<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\LessonNestedResource;
use App\Http\Resources\Nested\UserNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserProgressResource extends JsonResource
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
            'lesson' => new LessonNestedResource($this->lesson),
            'progress_time' => $this->progress_time,
            'is_completed' => $this->is_completed,
            'completed_at' => $this->completed_at?->format('d/m/Y H:i:s'),
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s')
        ];
    }
}
