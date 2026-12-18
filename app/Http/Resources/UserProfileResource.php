<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\PublicNewsletterNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserProfileResource extends JsonResource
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
            'professional_register' => $this->professional_register,
            'phone' => $this->is_contact_public ? $this->phone : null,
            'email' => $this->is_contact_public ? $this->email : null,
            'courses' => PublicCourseNestedResource::collection($this->whenLoaded('courseInstructor')),
            'newsletters' => PublicNewsletterNestedResource::collection($this->whenLoaded('newslettersActive')),
            'courses_total' => $this->courses_total,
            'newsletters_total' => $this->newsletters_total
        ];
    }
}
