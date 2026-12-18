<?php

namespace App\Http\Resources;

use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PublicCourseResource extends JsonResource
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
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
            'workload' => $this->workload,
            'thumbnail_path' => $this->makePublicBlobPath($this->thumbnail_path),
            'video_path' => $this->video_path,
            'certificate_validity_months' => $this->certificate_validity_months,
            'dependency' => $this->hasGlobalDependency() ? new PublicCourseNestedResource($this->dependency) : null,
            'training' => $this->training?->name,
            'entity' => $this->training?->entity?->name,
            'nodes' => PublicNodeResource::collection($this->nodes),
            'exam' => $this->examActive?->is_active ? $this->examActive?->name : null,
            'lessons_count' => $this->whenCounted('lessons'),
            'created_by_name' => $this->created_by_user?->name,
            'instructor_name' => $this->instructor?->name,
            'supervisor_name' => $this->supervisor?->name,
            'created_at' => $this->created_at?->format('d/m/Y H:i:s'),
            'updated_at' => $this->updated_at?->format('d/m/Y H:i:s'),
        ];
    }

    /** A rota publica so exibe o conteudo global, inclusive o curso do qual este depende. */
    private function hasGlobalDependency(): bool
    {
        $instructor = $this->dependency?->instructor;

        return $instructor !== null && $instructor->customer_id === null && (bool) $instructor->tenant?->is_default;
    }
}
