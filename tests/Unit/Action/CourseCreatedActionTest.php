<?php

namespace Tests\Unit\Action;

use App\Actions\Contracts\NotificationActionInterface;
use App\Actions\Implementation\NotificationActions\CourseCreatedAction;
use App\DTO\Service\NotificationServiceDTO;
use App\Enums\NotificationChannel;
use App\Models\Course;
use App\Models\User;
use App\Notifications\CourseCreatedNotification;
use App\Validators\Actions\CourseCreatedValidator;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseCreatedActionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Route::shouldReceive('has')->andReturn(true)->byDefault();
    }

    #[Test]
    public function it_executes_course_created_action_with_single_course()
    {
        $user   = User::factory()->create();
        $course = Course::factory()->create();

        (new CourseCreatedAction(new CourseCreatedValidator()))
            ->execute($this->makeDto($user, [
                'course'     => $course,
                'action_url' => 'test.route',
            ]));

        Notification::assertSentTo($user, CourseCreatedNotification::class);
    }

    #[Test]
    public function it_executes_course_created_action_with_multiple_courses()
    {
        $user    = User::factory()->create();
        $courses = Course::factory()->count(3)->create()->all();

        (new CourseCreatedAction(new CourseCreatedValidator()))
            ->execute($this->makeDto($user, [
                'course'     => $courses,
                'action_url' => 'test.route',
            ]));

        Notification::assertSentTo($user, CourseCreatedNotification::class);
    }

    #[Test]
    public function it_fails_without_course()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The course field is required.');

        (new CourseCreatedAction(new CourseCreatedValidator()))
            ->execute($this->makeDto($user, [
                'action_url' => 'test.route',
            ]));
    }

    #[Test]
    public function it_fails_when_course_is_not_a_course_instance()
    {
        $user = User::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('course must be an instance of Course.');

        (new CourseCreatedAction(new CourseCreatedValidator()))
            ->execute($this->makeDto($user, [
                'course'     => new \stdClass(),
                'action_url' => 'test.route',
            ]));
    }

    #[Test]
    public function it_fails_when_one_item_in_course_array_is_not_a_course_instance()
    {
        $user   = User::factory()->create();
        $course = Course::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('course must be an instance of Course.');

        (new CourseCreatedAction(new CourseCreatedValidator()))
            ->execute($this->makeDto($user, [
                'course'     => [$course, new \stdClass()],
                'action_url' => 'test.route',
            ]));
    }

    #[Test]
    public function it_fails_without_action_url()
    {
        $user   = User::factory()->create();
        $course = Course::factory()->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The action url field is required.');

        (new CourseCreatedAction(new CourseCreatedValidator()))
            ->execute($this->makeDto($user, [
                'course' => $course,
            ]));
    }

    #[Test]
    public function it_fails_when_action_url_is_not_a_valid_route()
    {
        $user   = User::factory()->create();
        $course = Course::factory()->create();

        Route::shouldReceive('has')->with('nonexistent.route')->andReturn(false);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('action_url is not a valid route.');

        (new CourseCreatedAction(new CourseCreatedValidator()))
            ->execute($this->makeDto($user, [
                'course'     => $course,
                'action_url' => 'nonexistent.route',
            ]));
    }

    private function makeDto(User $user, array $content): NotificationServiceDTO
    {
        return NotificationServiceDTO::fromArray([
            'userNotifiable' => $user,
            'channels'       => [NotificationChannel::MAIL->value],
            'actionClass'    => Mockery::mock(NotificationActionInterface::class),
            'content'        => $content,
        ]);
    }
}
