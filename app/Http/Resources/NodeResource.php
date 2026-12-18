<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\CourseNestedResource;
use App\Http\Resources\Nested\ExamNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NodeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'order' => $this->order,
            'course' => new CourseNestedResource($this->course),
            'exam' => $this->examActive ? new ExamNestedResource($this->examActive) : null,
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s'),
        ];
    }
}
