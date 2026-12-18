<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Node;
use App\Policies\ExamPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamPolicyTest extends TestCase
{
    private ExamPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new ExamPolicy();
    }

    #[Test]
    #[DataProvider('listAllowedRoles')]
    public function it_allows_list(string $role): void
    {
        $this->assertTrue($this->policy->list($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('listDeniedRoles')]
    public function it_denies_list(string $role): void
    {
        $this->assertFalse($this->policy->list($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('listAllowedRoles')]
    public function it_allows_create(string $role): void
    {
        $this->assertTrue($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('listDeniedRoles')]
    public function it_denies_create(string $role): void
    {
        $this->assertFalse($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $exam = Exam::factory()->create();
        $this->assertTrue($this->policy->show($user, $exam));
    }

    #[Test]
    public function it_allows_show_for_trainer_who_created_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create(['created_by' => $user->id]);
        $this->assertTrue($this->policy->show($user, $exam));
    }

    #[Test]
    public function it_denies_show_for_trainer_who_did_not_create_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create();
        $this->assertFalse($this->policy->show($user, $exam));
    }

    #[Test]
    #[DataProvider('showDeniedRoles')]
    public function it_denies_show_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $exam = Exam::factory()->create();
        $this->assertFalse($this->policy->show($user, $exam));
    }

    #[Test]
    public function it_allows_show_for_student_enrolled_in_the_course_of_an_active_exam(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $student->courses()->attach($course->id);
        $exam = Exam::factory()->create(['course_id' => $course->id, 'is_active' => true]);

        $this->assertTrue($this->policy->show($student, $exam));
    }

    #[Test]
    public function it_allows_show_for_student_enrolled_in_the_course_of_the_node_of_an_active_exam(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $node = Node::factory()->create();
        $student->courses()->attach($node->course_id);
        $exam = Exam::factory()->create(['node_id' => $node->id, 'is_active' => true]);

        $this->assertTrue($this->policy->show($student, $exam));
    }

    #[Test]
    public function it_denies_show_for_student_not_enrolled_in_the_course_of_the_exam(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $student->courses()->attach(Course::factory()->create()->id);
        $exam = Exam::factory()->create([
            'course_id' => Course::factory()->create()->id,
            'is_active' => true,
        ]);

        $this->assertFalse($this->policy->show($student, $exam));
    }

    #[Test]
    public function it_denies_show_for_student_not_enrolled_in_the_course_of_the_node_of_the_exam(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $student->courses()->attach(Course::factory()->create()->id);
        $exam = Exam::factory()->create([
            'node_id' => Node::factory()->create()->id,
            'is_active' => true,
        ]);

        $this->assertFalse($this->policy->show($student, $exam));
    }

    #[Test]
    public function it_denies_show_for_enrolled_student_when_the_exam_is_inactive(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $student->courses()->attach($course->id);
        $exam = Exam::factory()->create(['course_id' => $course->id, 'is_active' => false]);

        $this->assertFalse($this->policy->show($student, $exam));
    }

    #[Test]
    public function it_denies_show_for_student_when_the_exam_has_neither_course_nor_node(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $student->courses()->attach(Course::factory()->create()->id);
        $exam = Exam::factory()->create(['course_id' => null, 'node_id' => null, 'is_active' => true]);

        $this->assertFalse($this->policy->show($student, $exam));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $exam = Exam::factory()->create();
        $this->assertTrue($this->policy->update($user, $exam));
    }

    #[Test]
    public function it_allows_update_for_trainer_who_created_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create(['created_by' => $user->id]);
        $this->assertTrue($this->policy->update($user, $exam));
    }

    #[Test]
    public function it_denies_update_for_trainer_who_did_not_create_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create();
        $this->assertFalse($this->policy->update($user, $exam));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $exam = Exam::factory()->create();
        $this->assertTrue($this->policy->delete($user, $exam));
    }

    #[Test]
    #[DataProvider('listDeniedRoles')]
    public function it_denies_update_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $exam = Exam::factory()->create();
        $this->assertFalse($this->policy->update($user, $exam));
    }

    #[Test]
    public function it_allows_delete_for_trainer_who_created_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create(['created_by' => $user->id]);
        $this->assertTrue($this->policy->delete($user, $exam));
    }

    #[Test]
    public function it_denies_delete_for_trainer_who_did_not_create_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create();
        $this->assertFalse($this->policy->delete($user, $exam));
    }

    #[Test]
    #[DataProvider('listDeniedRoles')]
    public function it_denies_delete_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $exam = Exam::factory()->create();
        $this->assertFalse($this->policy->delete($user, $exam));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function listAllowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'trainer'   => [RoleNames::TRAINER->value],
        ];
    }

    public static function showDeniedRoles(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    public static function listDeniedRoles(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }
}
