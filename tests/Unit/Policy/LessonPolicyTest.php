<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\LessonPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonPolicyTest extends TestCase
{
    private LessonPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new LessonPolicy();
    }

    // --- show (Student: enrollment) ---

    #[Test]
    public function it_allows_show_for_enrolled_student(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $course->users()->attach($user->id);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $this->assertTrue($this->policy->show($user, $lesson));
    }

    #[Test]
    public function it_denies_show_for_unenrolled_student(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson = Lesson::factory()->create();

        $this->assertFalse($this->policy->show($user, $lesson));
    }

    // --- show (course hard-deleted: sem curso para checar o escopo) ---

    #[Test]
    #[DataProvider('adminAndDeveloperRoles')]
    public function it_allows_show_for_admin_and_developer_when_the_course_no_longer_exists(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = Lesson::factory()->create();
        $lesson->node->course->forceDelete();

        $this->assertTrue($this->policy->show($user, $lesson));
    }

    #[Test]
    #[DataProvider('scopedRoles')]
    public function it_denies_show_for_scoped_roles_when_the_course_no_longer_exists(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = Lesson::factory()->create();
        $lesson->node->course->forceDelete();

        $this->assertFalse($this->policy->show($user, $lesson));
    }

    public static function adminAndDeveloperRoles(): array
    {
        return [
            'admin' => [RoleNames::ADMIN->value],
            'developer' => [RoleNames::DEVELOPER->value],
        ];
    }

    public static function scopedRoles(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
            'manager' => [RoleNames::MANAGER->value],
            'director' => [RoleNames::DIRECTOR->value],
        ];
    }

    // --- show (soft-deleted course: enrolled student keeps access) ---

    #[Test]
    public function it_allows_show_for_enrolled_student_when_course_is_soft_deleted(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $course->users()->attach($user->id);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $course->delete();

        $this->assertTrue($this->policy->show($user, $lesson));
    }

    #[Test]
    public function it_denies_show_for_unenrolled_student_when_course_is_soft_deleted(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $course->delete();

        $this->assertFalse($this->policy->show($user, $lesson));
    }

    // --- show (Trainer: instructor or enrolled) ---

    #[Test]
    public function it_allows_show_for_trainer_who_is_instructor(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $this->assertTrue($this->policy->show($trainer, $lesson));
    }

    #[Test]
    public function it_allows_show_for_enrolled_trainer(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create();
        $course->users()->attach($trainer->id);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $this->assertTrue($this->policy->show($trainer, $lesson));
    }

    #[Test]
    public function it_denies_show_for_trainer_not_involved(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = Lesson::factory()->create();

        $this->assertFalse($this->policy->show($trainer, $lesson));
    }

    // --- show (Manager: any enrolled user in same customer) ---

    #[Test]
    public function it_allows_show_for_manager_with_enrolled_customer_user(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $course = Course::factory()->create();
        $enrolledUser = User::factory()->create(['customer_id' => $customer->id]);
        $course->users()->attach($enrolledUser->id);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $this->assertTrue($this->policy->show($manager, $lesson));
    }

    #[Test]
    public function it_denies_show_for_manager_with_no_enrolled_customer_user(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = Customer::factory()->create()->id;
        $manager->save();

        $lesson = Lesson::factory()->create();
        $this->assertFalse($this->policy->show($manager, $lesson));
    }

    // --- show (Director: any enrolled user in same tenant) ---

    #[Test]
    public function it_allows_show_for_director_with_enrolled_tenant_user(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $course = Course::factory()->create();
        $enrolledUser = User::factory()->create(['tenant_id' => $tenant->id]);
        $course->users()->attach($enrolledUser->id);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $this->assertTrue($this->policy->show($director, $lesson));
    }

    #[Test]
    public function it_denies_show_for_director_with_no_enrolled_tenant_user(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = Tenant::factory()->create()->id;
        $director->save();

        $lesson = Lesson::factory()->create();
        $this->assertFalse($this->policy->show($director, $lesson));
    }

    // --- show (Admin/Dev) ---

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = Lesson::factory()->create();
        $this->assertTrue($this->policy->show($user, $lesson));
    }

    // --- create ---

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

    // --- update ---

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = Lesson::factory()->create();
        $this->assertTrue($this->policy->update($user, $lesson));
    }

    #[Test]
    public function it_allows_update_for_trainer_who_owns_course(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $this->assertTrue($this->policy->update($trainer, $lesson));
    }

    #[Test]
    public function it_denies_update_for_trainer_who_does_not_own_course(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = Lesson::factory()->create();
        $this->assertFalse($this->policy->update($trainer, $lesson));
    }

    #[Test]
    #[DataProvider('updateDeleteDeniedRoles')]
    public function it_denies_update_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = Lesson::factory()->create();
        $this->assertFalse($this->policy->update($user, $lesson));
    }

    // --- delete ---

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = Lesson::factory()->create();
        $this->assertTrue($this->policy->delete($user, $lesson));
    }

    #[Test]
    public function it_allows_delete_for_trainer_who_owns_course(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $this->assertTrue($this->policy->delete($trainer, $lesson));
    }

    #[Test]
    public function it_denies_delete_for_trainer_who_does_not_own_course(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = Lesson::factory()->create();
        $this->assertFalse($this->policy->delete($trainer, $lesson));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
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
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }

    public static function updateDeleteDeniedRoles(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }
}
