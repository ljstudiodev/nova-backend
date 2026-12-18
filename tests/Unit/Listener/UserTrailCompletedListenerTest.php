<?php

namespace Tests\Unit\Listener;

use App\DTO\Repository\User\UserCoursesFiltersRepositoryDTO;
use App\Events\UserTrailCompletedEvent;
use App\Listeners\UserTrailCompletedListener;
use App\Models\User;
use App\Repositories\Contracts\User\UserCoursesRepositoryInterface;
use App\Services\Contracts\TrailServiceInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserTrailCompletedListenerTest extends TestCase
{
    #[Test]
    public function it_looks_up_trail_candidates_using_the_event_user_and_courses()
    {
        $user = User::factory()->create();
        $courseIds = [10, 20];

        $trails = new EloquentCollection();
        $completeIds = collect();

        $repository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $repository->shouldReceive('getTrailFromUserCourses')
            ->once()
            ->withArgs(function (UserCoursesFiltersRepositoryDTO $dto, User $eventUser) use ($courseIds, $user) {
                return $dto->course_id === $courseIds && $eventUser->is($user);
            })
            ->andReturn($trails);
        $repository->shouldReceive('getCompletedCourseIdsByUser')
            ->once()
            ->withArgs(fn (User $eventUser) => $eventUser->is($user))
            ->andReturn($completeIds);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('setTrailCompleted')
            ->once()
            ->with($trails, $completeIds);

        $event = new UserTrailCompletedEvent([
            'user' => $user,
            'courses' => $courseIds,
        ]);

        $listener = new UserTrailCompletedListener($repository, $trailService);
        $listener->handle($event);
    }

    #[Test]
    public function it_forwards_the_trails_and_completed_ids_returned_by_the_repository_to_the_service()
    {
        $user = User::factory()->create();

        $trails = new EloquentCollection();
        $completeIds = collect([1, 2, 3]);

        $repository = Mockery::mock(UserCoursesRepositoryInterface::class);
        $repository->shouldReceive('getTrailFromUserCourses')
            ->once()
            ->andReturn($trails);
        $repository->shouldReceive('getCompletedCourseIdsByUser')
            ->once()
            ->andReturn($completeIds);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('setTrailCompleted')
            ->once()
            ->withArgs(function ($receivedTrails, $receivedCompleteIds) use ($trails, $completeIds) {
                return $receivedTrails === $trails && $receivedCompleteIds === $completeIds;
            });

        $event = new UserTrailCompletedEvent([
            'user' => $user,
            'courses' => [1, 2, 3],
        ]);

        $listener = new UserTrailCompletedListener($repository, $trailService);
        $listener->handle($event);
    }
}
