<?php

namespace App\Listeners;

use App\DTO\Repository\User\UserCoursesFiltersRepositoryDTO;
use App\Events\UserTrailCompletedEvent;
use App\Repositories\Contracts\User\UserCoursesRepositoryInterface;
use App\Services\Contracts\TrailServiceInterface;
use Illuminate\Contracts\Queue\ShouldQueue;

class UserTrailCompletedListener implements ShouldQueue
{
    private UserCoursesRepositoryInterface $repository;
    private TrailServiceInterface $trailService;
    /**
     * Create the event listener.
     */
    public function __construct(UserCoursesRepositoryInterface $repository, TrailServiceInterface $trailService)
    {
        $this->repository = $repository;
        $this->trailService = $trailService;
    }

    /**
     * Handle the event.
     */
    public function handle(UserTrailCompletedEvent $event): void
    {
        $trails = $this->repository->getTrailFromUserCourses(UserCoursesFiltersRepositoryDTO::fromArray([
            'course_id' => $event->courses
        ]), $event->user);

        $completeIds = $this->repository->getCompletedCourseIdsByUser($event->user);

        $this->trailService->setTrailCompleted($trails, $completeIds);
    }
}
