<?php

namespace App\Repositories\Implementation\Course;

use App\DTO\Repository\Course\CoursesByUserPreferencesRepositoryDTO;
use App\Models\Course;
use App\Repositories\Contracts\Course\CoursesByUserPreferenceRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CoursesByUserPreferenceRepository implements CoursesByUserPreferenceRepositoryInterface
{
    private Course $courseModel;
    private const RELATIONS = [
        'training.entity',
        'dependency.exam',
        'dependency.examActive',
        'created_by_user',
        'supervisor',
        'instructor',
        'nodes.exam',
        'nodes.examActive'
    ];
    public function __construct(Course $courseModel)
    {
        $this->courseModel = $courseModel;
    }

    public function getCourses(CoursesByUserPreferencesRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->courseModel->coursesNotOwned($dto->user_id)
            ->with(self::RELATIONS)
            ->with(['exam' => function ($query) use ($dto){
                $query->where('is_active', true);
            }])
            ->withCount('lessons')
            ->where('is_active', true)
            ->whereHas('training', function ($query) use ($dto) {
                $query->where(function ($q) use ($dto) {
                    foreach ($dto->preferences as $preference) {
                        $q->orWhere(function ($sub) use ($preference) {
                            $sub->where('training_type', $preference['training_type'])
                                ->orWhere('entity_id', $preference['entity_id']);
                        });
                    }
                });
            })
            ->when($dto->created_at, function ($query) use ($dto) {
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto) {
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection?->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }
}
