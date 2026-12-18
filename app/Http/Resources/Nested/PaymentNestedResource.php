<?php

namespace App\Http\Resources\Nested;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentNestedResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * O recurso pode ser uma Payment (model do DB, com relacoes user/course)
     * ou um PaymentResponseDTO (resposta do gateway, sem relacoes).
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'transaction_id' => $this->transaction_id,
            'payment_method' => $this->payment_method,
            'status' => $this->status,
        ];
    }
}
