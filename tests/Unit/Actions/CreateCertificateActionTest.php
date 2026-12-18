<?php

namespace Tests\Unit\Actions;

use App\Actions\Contracts\CreateCertificateActionInterface;
use App\Actions\Implementation\CreateCertificateAction;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CreateCertificateActionTest extends TestCase
{
    private CreateCertificateAction $action;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = app()->make(CreateCertificateAction::class);
        Carbon::setTestNow(Carbon::create(2026, 10, 2, 12, 0, 0));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function enroll(User $user, Course $course): void
    {
        $user->courses()->attach($course->id, ['completed_at' => now()]);
    }

    #[Test]
    public function it_resolves_the_interface_to_the_implementation()
    {
        $this->assertInstanceOf(CreateCertificateAction::class, app(CreateCertificateActionInterface::class));
    }

    #[Test]
    public function it_issues_a_certificate_for_an_enrolled_course()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['certificate_validity_months' => null]);
        $this->enroll($user, $course);

        $this->action->execute([$course->id], $user->id);

        $this->assertDatabaseCount('certificates', 1);
        $this->assertDatabaseHas('certificates', ['user_id' => $user->id, 'course_id' => $course->id]);
    }

    #[Test]
    public function it_sets_the_due_date_from_the_course_validity_in_months()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['certificate_validity_months' => 6]);
        $this->enroll($user, $course);

        $this->action->execute([$course->id], $user->id);

        $certificate = Certificate::first();
        $this->assertSame('2027-04-02 12:00:00', $certificate->due_date->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function it_leaves_the_due_date_null_when_the_course_has_no_validity()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['certificate_validity_months' => null]);
        $this->enroll($user, $course);

        $this->action->execute([$course->id], $user->id);

        $this->assertNull(Certificate::first()->due_date);
    }

    #[Test]
    public function it_does_not_overflow_the_month_when_adding_the_validity()
    {
        Carbon::setTestNow(Carbon::create(2026, 1, 31, 8, 0, 0));
        $user = User::factory()->create();
        $course = Course::factory()->create(['certificate_validity_months' => 1]);
        $this->enroll($user, $course);

        $this->action->execute([$course->id], $user->id);

        // 31/01 + 1 mês = 28/02 (e não 03/03)
        $this->assertSame('2026-02-28', Certificate::first()->due_date->format('Y-m-d'));
    }

    #[Test]
    public function it_issues_one_certificate_per_course()
    {
        $user = User::factory()->create();
        $a = Course::factory()->create(['certificate_validity_months' => 3]);
        $b = Course::factory()->create(['certificate_validity_months' => null]);
        $this->enroll($user, $a);
        $this->enroll($user, $b);

        $this->action->execute([$a->id, $b->id], $user->id);

        $this->assertDatabaseCount('certificates', 2);
        $this->assertNotNull(Certificate::where('course_id', $a->id)->first()->due_date);
        $this->assertNull(Certificate::where('course_id', $b->id)->first()->due_date);
    }

    #[Test]
    public function it_is_idempotent_when_the_user_already_has_an_active_certificate()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['certificate_validity_months' => 6]);
        $this->enroll($user, $course);

        $this->action->execute([$course->id], $user->id);
        $first = Certificate::first();
        $this->action->execute([$course->id], $user->id);

        $this->assertDatabaseCount('certificates', 1);
        $this->assertSame($first->certificate_hash, Certificate::first()->certificate_hash);
    }

    #[Test]
    public function it_issues_a_new_certificate_when_the_previous_one_is_legacy()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['certificate_validity_months' => 6]);
        $this->enroll($user, $course);
        Certificate::factory()->legacy()->create(['user_id' => $user->id, 'course_id' => $course->id]);

        $this->action->execute([$course->id], $user->id);

        $this->assertSame(1, Certificate::count());
        $this->assertSame(2, Certificate::withTrashed()->count());
    }

    #[Test]
    public function it_does_not_issue_for_a_course_the_user_is_not_enrolled_in()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $this->action->execute([$course->id], $user->id);

        $this->assertDatabaseCount('certificates', 0);
    }

    #[Test]
    public function it_does_not_issue_for_a_soft_deleted_course()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['certificate_validity_months' => 6]);
        $this->enroll($user, $course);
        $course->delete();

        $this->action->execute([$course->id], $user->id);

        $this->assertDatabaseCount('certificates', 0);
    }

    #[Test]
    public function it_still_issues_the_other_courses_when_one_of_them_is_skipped()
    {
        $user = User::factory()->create();
        $deleted = Course::factory()->create();
        $valid = Course::factory()->create();
        $this->enroll($user, $deleted);
        $this->enroll($user, $valid);
        $deleted->delete();

        $this->action->execute([$deleted->id, $valid->id], $user->id);

        $this->assertDatabaseCount('certificates', 1);
        $this->assertDatabaseHas('certificates', ['course_id' => $valid->id]);
    }

    #[Test]
    public function it_does_nothing_for_an_empty_list_of_courses()
    {
        $user = User::factory()->create();

        $this->action->execute([], $user->id);

        $this->assertDatabaseCount('certificates', 0);
    }

    #[Test]
    public function it_issues_only_for_the_given_user()
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $course = Course::factory()->create();
        $this->enroll($user, $course);
        $this->enroll($other, $course);

        $this->action->execute([$course->id], $user->id);

        $this->assertDatabaseCount('certificates', 1);
        $this->assertDatabaseHas('certificates', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('certificates', ['user_id' => $other->id]);
    }
}
