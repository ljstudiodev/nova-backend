<?php

namespace Tests\Unit\Listener;

use App\DTO\Service\User\UserServiceDTO;
use App\Events\UserCourseCompletedEvent;
use App\Listeners\UserCourseCompletedListener;
use App\Services\Contracts\User\UserServiceInterface;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCourseCompletedListenerTest extends TestCase
{
    #[Test]
    public function it_marks_the_course_from_the_event_as_completed_for_the_event_user()
    {
        $userId = 10;
        $courseId = 42;

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('setCompletedUserCourses')
            ->once()
            ->withArgs(function (UserServiceDTO $dto, int $id) use ($userId, $courseId) {
                return $id === $userId
                    && $dto->courses === [['course_id' => $courseId]];
            });

        $event = new UserCourseCompletedEvent([
            'user_id' => $userId,
            'course_id' => $courseId,
        ]);

        $listener = new UserCourseCompletedListener($userService);
        $listener->handle($event);
    }

    #[Test]
    public function it_does_not_send_completed_at_to_the_service()
    {
        $event = new UserCourseCompletedEvent([
            'user_id' => 1,
            'course_id' => 2,
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('setCompletedUserCourses')
            ->once()
            ->withArgs(function (UserServiceDTO $dto) {
                return !array_key_exists('completed_at', $dto->courses[0]);
            });

        $listener = new UserCourseCompletedListener($userService);
        $listener->handle($event);
    }
}
