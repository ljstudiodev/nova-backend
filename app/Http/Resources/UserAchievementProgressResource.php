<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserAchievementProgressResource extends JsonResource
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
            'family_key' => $this->family_key,
            'name' => $this->name,
            'level' => $this->level,
            'icon_key' => $this->icon_key,
            'background_color' => $this->background_color,
            'rules' => $this->rules
        ];
    }
}
