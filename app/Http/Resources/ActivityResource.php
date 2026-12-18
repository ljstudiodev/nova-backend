<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\ExamAttemptNestedResource;
use App\Http\Resources\Nested\PaymentNestedResource;
use App\Http\Resources\Nested\UserNestedResource;
use App\Http\Resources\Nested\UserProgressNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityResource extends JsonResource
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
            'user' => ($u = $this->exam_attempt?->user ?? $this->user_progress?->user)
                ? new UserNestedResource($u) : null,
            'activity_type' => $this->activity_type->value,
            'exam_attempt' => $this->exam_attempt ? new ExamAttemptNestedResource($this->exam_attempt): null,
            'user_progress' => $this->user_progress ? new UserProgressNestedResource($this->user_progress) : null,
            'payment' => $this->payment ? new PaymentNestedResource($this->payment) : null,
            'ip_address' => $this->ip_address,
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s'),
        ];
    }
}
