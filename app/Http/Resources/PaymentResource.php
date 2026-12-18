<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\CourseNestedResource;
use App\Http\Resources\Nested\UserNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * Representa o model Payment (listagem), com as relacoes user e course.
     * A resposta do gateway (criacao/consulta) fica em PaymentResponseResource.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'transaction_id' => $this->transaction_id,
            'payment_method' => $this->payment_method,
            'status' => $this->status,
            'value_paid' => $this->value_paid,
            'created_at' => $this->created_at,
            'user' => new UserNestedResource($this->user),
            'course' => new CourseNestedResource($this->course),
        ];
    }
}
