<?php

namespace App\Http\Resources;

use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserCourseResource extends JsonResource
{
    use BuildsPublicBlobPathTrait;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'user_id' => $this->user_id,
            'vendor_id' => $this->vendor_id,
            'course_id' => $this->course_id,
            'course_name' => $this->course_name ?? null,
            'thumbnail_path' => self::makePublicBlobPath($this->thumbnail_path ?? null),
            'exam' => $this->exam_id ? [
                'id' => $this->exam_id,
                'name' => $this->exam_name,
                'is_active' => $this->exam_is_active,
            ] : null,
            'completed_at' => $this->completed_at,
            'created_at' => $this->created_at ? \Carbon\Carbon::parse($this->created_at)->format('d/m/Y H:i:s') : null,
            'updated_at' => $this->updated_at ? \Carbon\Carbon::parse($this->updated_at)->format('d/m/Y H:i:s') : null,
        ];
    }
}
