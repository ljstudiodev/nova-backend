<?php

namespace App\Listeners;

use App\DTO\Service\User\UserServiceDTO;
use App\Events\UserCourseCompletedEvent;
use App\Services\Contracts\User\UserServiceInterface;
use Carbon\Carbon;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class UserCourseCompletedListener implements ShouldQueue
{

    private UserServiceInterface $userService;
    /**
     * Create the event listener.
     */
    public function __construct(UserServiceInterface $userService)
    {
        $this->userService = $userService;
    }

    /**
     * Handle the event.
     */
    public function handle(UserCourseCompletedEvent $event): void
    {
        $this->userService->setCompletedUserCourses(UserServiceDTO::fromArray([
            'courses' => [
                [
                    'course_id' => $event->course_id,
                ]
            ],
        ]), $event->userId);
    }
}
