<?php

namespace Tests\Unit\Listener;

use App\Actions\Contracts\CreateCertificateActionInterface;
use App\Events\UserCertificateCreateEvent;
use App\Listeners\UserCertificateCreateListener;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Queue;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCertificateCreateListenerTest extends TestCase
{
    #[Test]
    public function it_delegates_the_whole_list_of_courses_and_the_user_to_the_action()
    {
        $action = Mockery::mock(CreateCertificateActionInterface::class);
        $action->shouldReceive('execute')
            ->once()
            ->with([10, 20, 30], 5);

        $listener = new UserCertificateCreateListener($action);
        $listener->handle(new UserCertificateCreateEvent(['user_id' => 5, 'course_ids' => [10, 20, 30]]));
    }

    #[Test]
    public function it_does_not_contain_business_rules_and_calls_the_action_exactly_once_per_event()
    {
        $action = Mockery::mock(CreateCertificateActionInterface::class);
        $action->shouldReceive('execute')->once();

        (new UserCertificateCreateListener($action))
            ->handle(new UserCertificateCreateEvent(['user_id' => 1, 'course_ids' => [1, 2, 3, 4]]));
    }

    #[Test]
    public function it_is_resolved_from_the_container_with_the_real_action()
    {
        $listener = app(UserCertificateCreateListener::class);

        $this->assertInstanceOf(UserCertificateCreateListener::class, $listener);
    }

    #[Test]
    public function it_issues_the_certificate_end_to_end_through_the_real_action()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $user->courses()->attach($course->id, ['completed_at' => now()]);

        app(UserCertificateCreateListener::class)
            ->handle(new UserCertificateCreateEvent(['user_id' => $user->id, 'course_ids' => [$course->id]]));

        $this->assertDatabaseHas('certificates', ['user_id' => $user->id, 'course_id' => $course->id]);
    }

    #[Test]
    public function it_runs_on_the_queue()
    {
        $this->assertInstanceOf(ShouldQueue::class, new UserCertificateCreateListener(
            Mockery::mock(CreateCertificateActionInterface::class)
        ));
    }

    #[Test]
    public function dispatching_the_event_queues_the_listener_instead_of_running_it_inline()
    {
        Queue::fake();
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $user->courses()->attach($course->id, ['completed_at' => now()]);

        UserCertificateCreateEvent::dispatch(['user_id' => $user->id, 'course_ids' => [$course->id]]);

        Queue::assertPushed(
            CallQueuedListener::class,
            fn (CallQueuedListener $job) => $job->class === UserCertificateCreateListener::class
        );
        $this->assertSame(0, Certificate::count(), 'Nada é emitido enquanto o worker não processa a fila');
    }
}
