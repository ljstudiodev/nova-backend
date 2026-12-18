<?php

namespace Tests\Unit\Listener;

use App\Events\CourseCreatedEvent;
use App\Listeners\CourseCreatedNewsletterListener;
use App\Models\Course;
use App\Models\Newsletter;
use App\Models\User;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * A criação de um curso gera uma newsletter em rascunho, assinada por quem o criou.
 */
class CourseCreatedNewsletterListenerTest extends TestCase
{
    #[Test]
    public function it_creates_a_draft_newsletter_authored_by_the_course_creator(): void
    {
        $creator = User::factory()->create();
        $course = Course::factory()->create(['name' => 'Laravel 101', 'created_by' => $creator->id]);

        app(CourseCreatedNewsletterListener::class)->handle(new CourseCreatedEvent($course));

        $newsletter = Newsletter::sole();
        $this->assertSame($creator->id, (int) $newsletter->user_id);
        $this->assertSame('Novo curso: Laravel 101', $newsletter->title);
        $this->assertSame('O curso Laravel 101 acaba de ser criado.', $newsletter->content);
        $this->assertFalse($newsletter->is_active);
    }

    #[Test]
    public function it_truncates_the_title_to_the_column_size(): void
    {
        $course = Course::factory()->create(['name' => str_repeat('a', 255)]);

        app(CourseCreatedNewsletterListener::class)->handle(new CourseCreatedEvent($course));

        $this->assertSame(255, mb_strlen(Newsletter::sole()->title));
    }

    #[Test]
    public function it_is_registered_for_the_course_created_event(): void
    {
        Event::fake();

        Event::assertListening(CourseCreatedEvent::class, CourseCreatedNewsletterListener::class);
    }

    #[Test]
    public function it_runs_in_the_background_and_only_after_the_commit(): void
    {
        $this->assertTrue(is_subclass_of(CourseCreatedNewsletterListener::class, ShouldQueue::class));
        $this->assertTrue(is_subclass_of(CourseCreatedNewsletterListener::class, ShouldHandleEventsAfterCommit::class));
    }
}
