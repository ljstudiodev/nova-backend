<?php

namespace App\Services\Implementation\Course;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\DTO\Service\Course\CourseServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Events\CourseCreatedEvent;
use App\Models\Course;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use App\Services\Contracts\Course\CourseServiceInterface;
use App\Traits\DispatchesMediaBlobDeletesTrait;
use App\Validators\Course\CourseValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CourseService implements CourseServiceInterface
{
    use DispatchesMediaBlobDeletesTrait;

    /** flag do request => coluna do curso cujo blob é apagado. */
    private const REMOVABLE_MEDIA = [
        'remove_thumbnail' => 'thumbnail_path',
        'remove_video_intro' => 'video_path',
    ];

    private CourseRepositoryInterface $courseRepository;
    private CourseValidator $courseValidator;

    public function __construct(
        CourseRepositoryInterface $courseRepository,
        CourseValidator           $courseValidator,
    ){
        $this->courseRepository = $courseRepository;
        $this->courseValidator  = $courseValidator;
    }

    /**
     * @param CourseServiceDTO $dtoService
     * @return LengthAwarePaginator
     */
    public function list(CourseServiceDTO $dtoService): LengthAwarePaginator|Collection
    {
        $this->courseValidator->validate(CrudRules::GET, $dtoService);

        $dtoRepository = CourseRepositoryDTO::fromArray($dtoService->toArray());
        return $this->courseRepository->getCourses($dtoRepository);
    }

    /**
     * @param int $id
     * @return Course
     */
    public function show(CourseServiceDTO $dtoService, int $id): Course{
        $this->courseValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = CourseRepositoryDTO::fromArray($dtoService->toArray());
        return $this->courseRepository->showCourseById($dtoRepository, $id);
    }

    /**
     * @param CourseServiceDTO $dtoService
     * @return LengthAwarePaginator
     */
   public function getMostAcquiredCourses(CourseServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->courseValidator->validate(CustomRules::GET_MOST_ACQUIRED_COURSES, $dtoService);

        $dtoRepository = CourseRepositoryDTO::fromArray($dtoService->toArray());
        return $this->courseRepository->getMostAcquiredCourses($dtoRepository);
    }

    /**
     * @param CourseServiceDTO $dtoService
     * @return Course
     */
    public function create(CourseServiceDTO $dtoService): Course
    {
        $this->courseValidator->validate(CrudRules::CREATE, $dtoService);

        $dtoRepository = CourseRepositoryDTO::fromArray($dtoService->toArray());
        $course = $this->courseRepository->create($dtoRepository);

        CourseCreatedEvent::dispatch($course);

        return $course;
    }

    /**
     * @param CourseServiceDTO $dtoService
     * @param int $id
     * @return Course
     */
    public function update(CourseServiceDTO $dtoService, int $id): Course
    {
        $this->courseValidator->validate(CrudRules::UPDATE, $dtoService, $id);

        $course = $this->courseRepository->getCourseById($id);
        $data = $this->withoutMediaFlags($dtoService->toUpdateArray(), self::REMOVABLE_MEDIA);

        $updated = $this->courseRepository->update(CourseRepositoryDTO::fromArray($data), $course);

        // remove_* = true: apagamos o blob no Azure; o evento BlobDeleted chega no
        // webhook, que é quem zera a coluna no banco.
        $this->dispatchMediaBlobDeletes($course, $dtoService, self::REMOVABLE_MEDIA);

        return $updated;
    }

    /**
     * @param int $id
     * @return Course
     * @throws ConflictHttpException
     */
    public function restore(int $id): Course
    {
        $course = $this->courseRepository->getCourseByIdWithTrashed($id);

        if (!$course->trashed()) {
            throw new ConflictHttpException("Course $id is not deleted.");
        }

        if ($course->training()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Training of course $id is deleted. Restore the training first.");
        }

        if ($course->dependency()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Dependency of course $id is deleted. Restore the dependency course first.");
        }

        return $this->courseRepository->restore($course);
    }

    /**
     * @param int $id
     * @return void
     */
    public function delete(int $id): void
    {
        $course = $this->courseRepository->getCourseById($id);
        $this->courseRepository->delete($course);
    }
}
