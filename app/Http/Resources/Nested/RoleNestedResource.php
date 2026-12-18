<?php

namespace App\Http\Resources\Nested;

use Illuminate\Http\Resources\Json\JsonResource;

class RoleNestedResource extends JsonResource
{
    public function toArray($request){
        return [
            'id' => $this->id,
            'name' => $this->name,
            'guard_name' => $this->guard_name,
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
        ];
    }
}
