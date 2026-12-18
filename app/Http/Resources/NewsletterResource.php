<?php

namespace App\Http\Resources;

use App\Http\Resources\Nested\UserNestedResource;
use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NewsletterResource extends JsonResource
{
    use BuildsPublicBlobPathTrait;

    //
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user' => new UserNestedResource($this->user),
            'title' => $this->title,
            'content' => $this->content,
            'media_path' => $this->makePublicBlobPath($this->media_path),
            'created_at' => $this->created_at->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at->format('d/m/Y H:i:s')
        ];
    }
}
