<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\LessonAttachmentNestedResource;
use App\Http\Resources\Nested\NodeNestedResource;
use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LessonResource extends JsonResource
{
    use BuildsPublicBlobPathTrait;

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'order' => $this->order,
            'node' => $this->node ? new NodeNestedResource($this->node) : null,
            'video_path' => $this->video_path,
            'thumbnail_path' => $this->makePublicBlobPath($this->thumbnail_path),
            'attachments' => LessonAttachmentNestedResource::collection($this->attachments),
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s'),
        ];
    }
}
