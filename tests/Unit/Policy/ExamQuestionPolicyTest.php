<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Policies\ExamQuestionPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionPolicyTest extends TestCase
{
    private ExamQuestionPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new ExamQuestionPolicy();
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_list(string $role): void
    {
        $this->assertTrue($this->policy->list($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_list(string $role): void
    {
        $this->assertFalse($this->policy->list($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_allows_create(string $role): void
    {
        $this->assertTrue($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_create(string $role): void
    {
        $this->assertFalse($this->policy->create($this->authenticatedUser($role)));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $question = ExamQuestion::factory()->create();
        $this->assertTrue($this->policy->show($user, $question));
    }

    #[Test]
    public function it_allows_show_for_trainer_who_created_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create(['created_by' => $user->id]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        $this->assertTrue($this->policy->show($user, $question));
    }

    #[Test]
    public function it_denies_show_for_trainer_who_did_not_create_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $question = ExamQuestion::factory()->create();
        $this->assertFalse($this->policy->show($user, $question));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_show_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $question = ExamQuestion::factory()->create();
        $this->assertFalse($this->policy->show($user, $question));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $question = ExamQuestion::factory()->create();
        $this->assertTrue($this->policy->update($user, $question));
    }

    #[Test]
    public function it_allows_update_for_trainer_who_created_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create(['created_by' => $user->id]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        $this->assertTrue($this->policy->update($user, $question));
    }

    #[Test]
    public function it_denies_update_for_trainer_who_did_not_create_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $question = ExamQuestion::factory()->create();
        $this->assertFalse($this->policy->update($user, $question));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $question = ExamQuestion::factory()->create();
        $this->assertTrue($this->policy->delete($user, $question));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_update_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $question = ExamQuestion::factory()->create();
        $this->assertFalse($this->policy->update($user, $question));
    }

    #[Test]
    public function it_allows_delete_for_trainer_who_created_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create(['created_by' => $user->id]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        $this->assertTrue($this->policy->delete($user, $question));
    }

    #[Test]
    public function it_denies_delete_for_trainer_who_did_not_create_exam(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $question = ExamQuestion::factory()->create();
        $this->assertFalse($this->policy->delete($user, $question));
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_delete_for_non_allowed_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $question = ExamQuestion::factory()->create();
        $this->assertFalse($this->policy->delete($user, $question));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function allowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'trainer'   => [RoleNames::TRAINER->value],
        ];
    }

    public static function deniedRoles(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }
}
