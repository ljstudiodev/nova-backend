<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\ExamNestedResource;
use App\Models\ExamQuestion;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExamQuestionResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canList = $request->user()?->can('list', ExamQuestion::class);
        return [
            'id' => $this->id,
            'exam' => new ExamNestedResource($this->exam),
            'question' => $this->question,
            'question_type' => $this->question_type->value,
            'options' => json_encode($this->options),
            'correct_answer' => $this->when($canList, $this->correct_answer),
            'score' => $this->score,
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s'),
        ];
    }
}
