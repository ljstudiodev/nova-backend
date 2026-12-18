<?php

namespace App\Http\Resources\Nested;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserCourseNestedResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
        public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'price'        => $this->price,
            'vendor_id'    => $this->pivot->vendor_id,
            'is_completed' => $this->pivot->completed_at !== null,
            'created_at'   => $this->pivot->created_at->format('d-m-Y'),
            'updated_at'   => $this->pivot->updated_at->format('d-m-Y'),
        ];
    }
}
