<?php

namespace App\Repositories\Implementation\Course;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\DTO\Response\MostAcquiredCoursesResponseDTO;
use App\Models\Course;
use App\Models\UserCoursePivot;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use App\Traits\ScopesByInstructor;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class CourseRepository implements CourseRepositoryInterface
{
    use ScopesByInstructor;

    private Course $courseModel;
    private const RELATIONS = [
        'training.entity',
        'dependency.exam',
        'dependency.examActive',
        'created_by_user.roles',
        'supervisor.roles',
        'instructor.roles',
        'nodes.exam',
        'nodes.examActive',
        'exam',
        'examActive'
    ];

    public function __construct(Course $course){
        $this->courseModel = $course;
    }

    public function create(CourseRepositoryDTO $dto): Course{
        $data = $dto->toArray();
        $data['is_active'] = $dto->is_active ?? false;
        $course = $this->courseModel->create($data);
        return $course
            ->load(self::RELATIONS)
            ->loadCount('lessons');
    }

    /**
     * @param CourseRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getCourses(CourseRepositoryDTO $dto): LengthAwarePaginator|Collection{
        $query = $this->courseModel
            ->with(self::RELATIONS)
            ->withCount('lessons')
            ->when($dto->name, function ($query) use ($dto){
                $query->where('name', 'LIKE', "%{$dto->name}%");
            })
            ->when($dto->course_dependency_id, function ($query) use ($dto){
                is_array($dto->course_dependency_id) ? $query->whereIn('course_dependency_id', $dto->course_dependency_id) :
                    $query->where('course_dependency_id', $dto->course_dependency_id);
            })
            ->when($dto->price, function ($query) use ($dto){
                $query->whereBetween('price', $dto->price);
            })
            ->when($dto->workload, function ($query) use ($dto){
                $query->whereBetween('workload', $dto->workload);
            })
            ->when($dto->training_id, function ($query) use ($dto){
                is_array($dto->training_id) ? $query->whereIn('training_id', $dto->training_id) :
                    $query->where('training_id', $dto->training_id);
            })
            ->when($dto->entity_id, function ($query) use ($dto){
                $query->whereHas('training', function ($query) use ($dto){
                    is_array($dto->entity_id) ? $query->whereIn('entity_id', $dto->entity_id) :
                        $query->where('entity_id', $dto->entity_id);
                });
            })
            ->when($dto->created_by, function ($query) use ($dto){
                is_array($dto->created_by) ? $query->whereIn('created_by', $dto->created_by) :
                    $query->where('created_by', $dto->created_by);
            })
            ->when($dto->instructor_id, function ($query) use ($dto){
                is_array($dto->instructor_id) ? $query->whereIn('instructor_id', $dto->instructor_id) :
                    $query->where('instructor_id', $dto->instructor_id);
            })
            ->when($dto->supervisor_id, function ($query) use ($dto){
                is_array($dto->supervisor_id) ? $query->whereIn('supervisor_id', $dto->supervisor_id) :
                    $query->where('supervisor_id', $dto->supervisor_id);
            })
            ->tap(fn ($query) => $this->scopeByInstructor($query, 'instructor', $dto->tenant_id, $dto->customer_id, $dto->content_visibility))
            ->when($dto->is_active !== null, function ($query) use ($dto){
                $query->where('is_active', $dto->is_active);
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    /**
     * @param CourseRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getMostAcquiredCourses(CourseRepositoryDTO $dto): LengthAwarePaginator{
        $query = UserCoursePivot::query()
            ->join('courses', 'courses.id', '=', 'user_has_courses.course_id')
            ->select('courses.id', 'courses.name', 'courses.thumbnail_path', DB::raw('count(user_has_courses.course_id) as courses_acquired'))
            ->when($dto->is_active !== null,function ($query) use ($dto){
                $query->where('courses.is_active', $dto->is_active);
            })
            ->groupBy('courses.id', 'courses.name', 'courses.thumbnail_path')
            ->orderByDesc('courses_acquired');

        $query->when($dto->time_range, function ($query) use ($dto){
            $query->whereBetween('user_has_courses.created_at', [Carbon::now()->startOf($dto->time_range->value), Carbon::now()->endOf($dto->time_range->value)]);
        });
        $query->when($dto->created_by, function ($query) use ($dto){
            $query->whereHas('course', function ($query) use ($dto){
                if(is_array($dto->created_by)) {
                    $query->whereIn('created_by', $dto->created_by);
                } else {
                    $query->where('created_by', $dto->created_by);
                }
            });
        });
        $query->when($dto->instructor_id, function ($query) use ($dto){
            $query->whereHas('course', function ($query) use ($dto){
                if(is_array($dto->instructor_id)) {
                    $query->whereIn('instructor_id', $dto->instructor_id);
                } else {
                    $query->where('instructor_id', $dto->instructor_id);
                }
            });
        });
        $query->when($dto->supervisor_id, function ($query) use ($dto){
            $query->whereHas('course', function ($query) use ($dto){
                if(is_array($dto->supervisor_id)) {
                    $query->whereIn('supervisor_id', $dto->supervisor_id);
                } else {
                    $query->where('supervisor_id', $dto->supervisor_id);
                }
            });
        });
        $query->when($dto->entity_id, function ($query) use ($dto){
            $query->whereHas('course', function($query) use ($dto){
                $query->whereHas('training', function($query) use ($dto){
                    if(is_array($dto->entity_id)) {
                        $query->whereIn('trainings.entity_id', $dto->entity_id);
                    } else {
                        $query->where('trainings.entity_id', $dto->entity_id);
                    }
                });
            });
        });
        $query->when($dto->tenant_id, function ($query) use ($dto){
            $query->whereHas('user', function ($query) use ($dto) {
                $query->where('users.tenant_id', $dto->tenant_id);
            });
        });
        // Aqui tenant_id/customer_id sao de quem adquiriu; o alcance e sempre o do instrutor do curso
        $query->when($dto->content_visibility, function ($query) use ($dto){
            $query->whereHas('course', fn ($query) => $this->scopeByInstructor($query, 'instructor', null, null, $dto->content_visibility));
        });
        $query->when($dto->customer_id, function ($query) use ($dto){
            $query->whereHas('user', function ($query) use ($dto){
                $query->where('users.customer_id', $dto->customer_id);
            });
        });
        $query->when($dto->created_at, function ($query) use ($dto){
            $query->whereBetween('user_has_courses.created_at', $dto->created_at);
        });
        $query->when($dto->updated_at, function ($query) use ($dto){
            $query->whereBetween('user_has_courses.updated_at', $dto->updated_at);
        });

        $paginator = $query->paginate($dto->perPage ?? 10);
        $paginator->setCollection($paginator->getCollection()->map(function ($item){
            return  MostAcquiredCoursesResponseDTO::fromQuery($item);
        }));

        return $paginator;
    }

    /**
     * @param int $id
     * @return Course
     */
    public function getCourseById(int $id): Course{
        return $this->courseModel
            ->with(self::RELATIONS)
            ->withCount('lessons')
            ->findOrFail($id);
    }

    public function showCourseById(CourseRepositoryDTO $dto, int $id): Course{
        return $this->courseModel
            ->tap(fn ($query) => $this->scopeByInstructor($query, 'instructor', $dto->tenant_id, $dto->customer_id, $dto->content_visibility))
            ->with(self::RELATIONS)
            ->withCount('lessons')
            ->findOrFail($id);
    }

    /**
     * @param CourseRepositoryDTO $dto
     * @param Course $course
     * @return Course
     */
    public function update(CourseRepositoryDTO $dto, Course $course): Course{
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $course->{$dbColumn} = $dbValue;
        }
        $course->save();
        return $course
            ->load(self::RELATIONS)
            ->loadCount('lessons');
    }

    /**
     * @param Course $course
     * @return void
     */
    public function delete(Course $course): void{
        $course->delete();
    }

    /**
     * @param int $id
     * @return Course
     */
    public function getCourseByIdWithTrashed(int $id): Course{
        return $this->courseModel
            ->withTrashed()
            ->with(self::RELATIONS)
            ->withCount('lessons')
            ->findOrFail($id);
    }

    /**
     * @param Course $course
     * @return Course
     */
    public function restore(Course $course): Course{
        $course->restore();

        return $course
            ->load(self::RELATIONS)
            ->loadCount('lessons');
    }
}
