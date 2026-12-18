<?php

namespace Tests\Unit\Rules;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\User;
use App\Policies\CoursePolicy;
use App\Rules\ExistsWithTrashedRule;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExistsRuleTest extends TestCase
{
    private function passes(?User $user, mixed $value, bool $withRelated = true): bool
    {
        $rule = $withRelated
            ? ExistsWithTrashedRule::make($user, 'courses', 'id', CoursePolicy::class, Course::class, $value)
            : ExistsWithTrashedRule::make($user, 'courses', 'id', CoursePolicy::class);

        return Validator::make(['course_id' => $value], ['course_id' => [$rule]])->passes();
    }

    private function userWithRole(RoleNames $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    private function trashedCourse(array $attributes = []): Course
    {
        $course = Course::factory()->create($attributes);
        $course->delete();

        return $course;
    }

    public static function rolesThatCanDelete(): array
    {
        return [
            'admin' => [RoleNames::ADMIN],
            'developer' => [RoleNames::DEVELOPER],
        ];
    }

    public static function rolesThatCannotDelete(): array
    {
        return [
            'student' => [RoleNames::STUDENT],
            'director' => [RoleNames::DIRECTOR],
            'manager' => [RoleNames::MANAGER],
        ];
    }

    #[Test]
    #[DataProvider('rolesThatCanDelete')]
    public function it_accepts_a_soft_deleted_record_when_the_policy_allows_delete(RoleNames $role)
    {
        $course = $this->trashedCourse();

        $this->assertTrue($this->passes($this->userWithRole($role), $course->id));
    }

    #[Test]
    #[DataProvider('rolesThatCannotDelete')]
    public function it_rejects_a_soft_deleted_record_when_the_policy_denies_delete(RoleNames $role)
    {
        $course = $this->trashedCourse();

        $this->assertFalse($this->passes($this->userWithRole($role), $course->id));
    }

    #[Test]
    public function it_accepts_a_soft_deleted_record_owned_by_the_trainer()
    {
        $trainer = $this->userWithRole(RoleNames::TRAINER);
        $course = $this->trashedCourse(['instructor_id' => $trainer->id]);

        $this->assertTrue($this->passes($trainer, $course->id));
    }

    #[Test]
    public function it_rejects_a_soft_deleted_record_owned_by_another_trainer()
    {
        $trainer = $this->userWithRole(RoleNames::TRAINER);
        $course = $this->trashedCourse();

        $this->assertFalse($this->passes($trainer, $course->id));
    }

    #[Test]
    public function it_rejects_a_soft_deleted_record_when_there_is_no_user()
    {
        $course = $this->trashedCourse();

        $this->assertFalse($this->passes(null, $course->id));
    }

    #[Test]
    public function it_rejects_a_soft_deleted_record_when_related_class_and_register_are_not_sent()
    {
        $course = $this->trashedCourse();

        $this->assertFalse($this->passes($this->userWithRole(RoleNames::ADMIN), $course->id, false));
    }

    #[Test]
    public function it_accepts_an_active_record_for_any_user()
    {
        $course = Course::factory()->create();

        $this->assertTrue($this->passes($this->userWithRole(RoleNames::ADMIN), $course->id));
        $this->assertTrue($this->passes($this->userWithRole(RoleNames::STUDENT), $course->id));
        $this->assertTrue($this->passes(null, $course->id));
    }

    #[Test]
    public function it_rejects_a_record_that_does_not_exist_without_throwing()
    {
        $admin = $this->userWithRole(RoleNames::ADMIN);

        $this->assertFalse($this->passes($admin, 999999));
        $this->assertFalse($this->passes(null, 999999));
    }

    #[Test]
    public function it_rejects_a_non_numeric_value_without_throwing()
    {
        $admin = $this->userWithRole(RoleNames::ADMIN);

        $this->assertFalse($this->passes($admin, 'abc'));
        $this->assertFalse($this->passes($admin, ['1']));
        $this->assertFalse($this->passes($admin, null));
    }
}
