<?php

namespace App\Http\Resources;

use App\Traits\BuildsPublicBlobPathTrait;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserCoursesTrainingResource extends JsonResource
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
            'training_id' => $this->training_id,
            'training_name' => $this->training_name,
            'courses' => $this->courses,
        ];
    }

    public static function collection($resource)
    {
        $grouped = $resource->getCollection()
            ->groupBy('training_id')
            ->map(function ($items) {
                $first = $items->first();
                return (object) [
                    'user_id' => $first->user_id,
                    'training_id' => $first->training_id,
                    'training_name' => $first->training_name,
                    'courses' => $items->map(function ($item) use ($first){
                        return (object) [
                            'course_id' => $item->course_id,
                            'course_name' => $item->course_name,
                            'thumbnail_path' => self::makePublicBlobPath($item->thumbnail_path),
                            'course_price' => $item->course_price,
                        ];
                    }),
                ];
            })
            ->values();

        return parent::collection(
            $resource->setCollection($grouped)
        );
    }
}
