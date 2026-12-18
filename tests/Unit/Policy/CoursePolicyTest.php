<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Policies\CoursePolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CoursePolicyTest extends TestCase
{
    private CoursePolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new CoursePolicy();
    }

    #[Test]
    #[DataProvider('createAllowedRoles')]
    public function it_allows_create(string $role): void
    {
        $this->assertTrue($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('createDeniedRoles')]
    public function it_denies_create(string $role): void
    {
        $this->assertFalse($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create();
        $this->assertTrue($this->policy->update($user, $course));
    }

    #[Test]
    #[DataProvider('deniedOwnershipRoles')]
    public function it_denies_update_for_non_owners(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create();
        $this->assertFalse($this->policy->update($user, $course));
    }

    #[Test]
    public function it_allows_update_for_trainer_who_owns_course(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $user->id]);
        $this->assertTrue($this->policy->update($user, $course));
    }

    #[Test]
    public function it_denies_update_for_trainer_who_does_not_own_course(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create();
        $this->assertFalse($this->policy->update($user, $course));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create();
        $this->assertTrue($this->policy->delete($user, $course));
    }

    #[Test]
    #[DataProvider('deniedOwnershipRoles')]
    public function it_denies_delete_for_non_owners(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create();
        $this->assertFalse($this->policy->delete($user, $course));
    }

    #[Test]
    public function it_allows_delete_for_trainer_who_owns_course(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $user->id]);
        $this->assertTrue($this->policy->delete($user, $course));
    }

    #[Test]
    public function it_denies_delete_for_trainer_who_does_not_own_course(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create();
        $this->assertFalse($this->policy->delete($user, $course));
    }

    public static function createAllowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'trainer'   => [RoleNames::TRAINER->value],
        ];
    }

    public static function createDeniedRoles(): array
    {
        return [
            'student'  => [RoleNames::STUDENT->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function deniedOwnershipRoles(): array
    {
        return [
            'student'  => [RoleNames::STUDENT->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    #[Test]
    #[DataProvider('createAllowedRoles')]
    public function it_allows_show_of_inactive_course_for_staff_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create(['is_active' => false]);

        $this->assertTrue($this->policy->show($user, $course));
    }

    #[Test]
    #[DataProvider('deniedOwnershipRoles')]
    public function it_allows_show_of_active_course_for_restricted_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create(['is_active' => true]);

        $this->assertTrue($this->policy->show($user, $course));
    }

    #[Test]
    #[DataProvider('deniedOwnershipRoles')]
    public function it_denies_show_of_inactive_course_for_restricted_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create(['is_active' => false]);

        $this->assertFalse($this->policy->show($user, $course));
    }
}
