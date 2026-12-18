<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\UserNestedResource;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AchievementResource extends JsonResource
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
            'createdBy' => new UserNestedResource($this->createdBy),
            'family_key' => $this->family_key,
            'level' => $this->level,
            'icon_key' => $this->icon_key,
            'background_color' => $this->background_color,
            'is_active' => $this->is_active,
            'description' => $this->description,
            'earned_at' => $this->whenPivotLoaded('user_has_achievements', fn () => $this->pivot->created_at),
            'seen_at'   => $this->whenPivotLoaded('user_has_achievements', fn () => $this->pivot->seen_at),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at
        ];
    }
}
