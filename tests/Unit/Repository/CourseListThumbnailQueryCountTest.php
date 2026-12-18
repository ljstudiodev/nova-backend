<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\DTO\Repository\User\UserCoursesFiltersRepositoryDTO;
use App\Enums\TimeRange;
use App\Http\Resources\MostAcquiredCoursesResource;
use App\Http\Resources\UserCourseResource;
use App\Http\Resources\UserCoursesTrainingResource;
use App\Models\Course;
use App\Models\User;
use App\Repositories\Implementation\Course\CourseRepository;
use App\Repositories\Implementation\User\UserCoursesRepository;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A capa vem na própria query das listagens: a quantidade de queries não pode
 * crescer com o número de cursos (sem N+1).
 */
class CourseListThumbnailQueryCountTest extends TestCase
{
    private const STORED = '/blobServices/default/containers/c/blobs/courses/1/thumbnail.png';

    private function acquireCourses(User $user, int $amount): void
    {
        Course::factory()->count($amount)->create(['thumbnail_path' => self::STORED])
            ->each(fn (Course $course) => $user->courses()->attach($course->id, ['created_at' => now()->startOfMonth()]));
    }

    /** Roda o callback (repository + resource) e devolve quantas queries ele fez. */
    private function countQueries(callable $run): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $run();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    private function assertQueryCountDoesNotGrow(callable $run): void
    {
        $user = User::factory()->create();
        $this->acquireCourses($user, 1);
        $few = $this->countQueries(fn () => $run($user));

        $this->acquireCourses($user, 4);
        $many = $this->countQueries(fn () => $run($user));

        $this->assertSame($few, $many, "Queries grew from {$few} to {$many}: possible N+1.");
    }

    #[Test]
    public function user_courses_do_not_run_extra_queries_per_course(): void
    {
        $repository = app(UserCoursesRepository::class);

        $this->assertQueryCountDoesNotGrow(function (User $user) use ($repository) {
            $result = $repository->getUserCourses(UserCoursesFiltersRepositoryDTO::fromArray([]), $user->id);
            UserCourseResource::collection($result)->toResponse(request());
        });
    }

    #[Test]
    public function user_courses_trainings_do_not_run_extra_queries_per_course(): void
    {
        $repository = app(UserCoursesRepository::class);

        $this->assertQueryCountDoesNotGrow(function (User $user) use ($repository) {
            $result = $repository->getUserCoursesTrainings(UserCoursesFiltersRepositoryDTO::fromArray([]), $user->id);
            UserCoursesTrainingResource::collection($result)->toResponse(request());
        });
    }

    #[Test]
    public function most_acquired_courses_do_not_run_extra_queries_per_course(): void
    {
        $repository = app(CourseRepository::class);

        $this->assertQueryCountDoesNotGrow(function () use ($repository) {
            $result = $repository->getMostAcquiredCourses(
                CourseRepositoryDTO::fromArray(['perPage' => 50, 'time_range' => TimeRange::MONTHLY])
            );
            MostAcquiredCoursesResource::collection($result)->toResponse(request());
        });
    }
}
