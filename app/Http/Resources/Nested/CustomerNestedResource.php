<?php

namespace App\Http\Resources\Nested;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CustomerNestedResource extends JsonResource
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
            'company_alias' => $this->company_alias,
            'company_name' => $this->company_name,
            'company_doc' => $this->company_doc,
            'phone' => $this->phone,
            'site' => $this->site,
            'address' => $this->address,
            'country_id' => $this->country_id,
            'state' => $this->state,
            'city' => $this->city,
            'zipcode' => $this->zipcode,
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s')
        ];
    }
}
