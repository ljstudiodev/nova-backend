<?php

namespace App\Http\Resources\Nested;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserNestedResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $canViewContact = $this->forceContact || $request->user()?->can('show', $this->resource);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->when($canViewContact, $this->email),
            'user_doc' => $this->when($canViewContact, $this->user_doc),
            'voucher' => $this->when($canViewContact, $this->voucher),
            'phone' => $this->when($canViewContact, $this->phone),
            'email_verified_at' => $this->email_verified_at,
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s'),
        ];
    }
}
