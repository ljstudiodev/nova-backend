<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Tenant;
use App\Models\User;
use App\Policies\ExamAttemptPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamAttemptPolicyTest extends TestCase
{
    private ExamAttemptPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new ExamAttemptPolicy();
    }

    // --- show ---

    #[Test]
    public function it_allows_show_for_student_own_attempt(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $attempt = ExamAttempt::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $attempt));
    }

    #[Test]
    public function it_denies_show_for_student_other_attempt(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->show($user, $attempt));
    }

    #[Test]
    public function it_allows_show_for_trainer_own_attempt(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $attempt = ExamAttempt::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->show($user, $attempt));
    }

    #[Test]
    public function it_allows_show_for_trainer_who_owns_course(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $exam = Exam::factory()->create(['course_id' => $course->id]);
        $attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id]);
        $this->assertTrue($this->policy->show($trainer, $attempt));
    }

    #[Test]
    public function it_denies_show_for_trainer_not_involved(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->show($trainer, $attempt));
    }

    #[Test]
    public function it_allows_show_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $attemptOwner = User::factory()->create(['tenant_id' => $tenant->id]);
        $attempt = ExamAttempt::factory()->create(['user_id' => $attemptOwner->id]);
        $this->assertTrue($this->policy->show($director, $attempt));
    }

    #[Test]
    public function it_denies_show_for_director_in_different_tenant(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = Tenant::factory()->create()->id;
        $director->save();

        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->show($director, $attempt));
    }

    #[Test]
    public function it_allows_show_for_manager_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $attemptOwner = User::factory()->create(['customer_id' => $customer->id]);
        $attempt = ExamAttempt::factory()->create(['user_id' => $attemptOwner->id]);
        $this->assertTrue($this->policy->show($manager, $attempt));
    }

    #[Test]
    public function it_denies_show_for_manager_in_different_customer(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = Customer::factory()->create()->id;
        $manager->save();

        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->show($manager, $attempt));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_show_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $attempt = ExamAttempt::factory()->create();
        $this->assertTrue($this->policy->show($user, $attempt));
    }

    // --- update ---

    #[Test]
    public function it_denies_update_for_student_own_attempt(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $attempt = ExamAttempt::factory()->create(['user_id' => $user->id]);
        $this->assertFalse($this->policy->update($user, $attempt));
    }

    #[Test]
    public function it_denies_update_for_student_other_attempt(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->update($user, $attempt));
    }

    #[Test]
    public function it_allows_update_for_trainer_own_attempt(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);
        $attempt = ExamAttempt::factory()->create(['user_id' => $user->id]);
        $this->assertTrue($this->policy->update($user, $attempt));
    }

    #[Test]
    public function it_allows_update_for_trainer_who_owns_course(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $exam = Exam::factory()->create(['course_id' => $course->id]);
        $attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id]);
        $this->assertTrue($this->policy->update($trainer, $attempt));
    }

    #[Test]
    public function it_denies_update_for_trainer_not_involved(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->update($trainer, $attempt));
    }

    #[Test]
    public function it_denies_update_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $attemptOwner = User::factory()->create(['tenant_id' => $tenant->id]);
        $attempt = ExamAttempt::factory()->create(['user_id' => $attemptOwner->id]);
        $this->assertFalse($this->policy->update($director, $attempt));
    }

    #[Test]
    public function it_denies_update_for_director_in_different_tenant(): void
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = Tenant::factory()->create()->id;
        $director->save();

        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->update($director, $attempt));
    }

    #[Test]
    public function it_denies_update_for_manager_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $attemptOwner = User::factory()->create(['customer_id' => $customer->id]);
        $attempt = ExamAttempt::factory()->create(['user_id' => $attemptOwner->id]);
        $this->assertFalse($this->policy->update($manager, $attempt));
    }

    #[Test]
    public function it_denies_update_for_manager_in_different_customer(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = Customer::factory()->create()->id;
        $manager->save();

        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->update($manager, $attempt));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $attempt = ExamAttempt::factory()->create();
        $this->assertTrue($this->policy->update($user, $attempt));
    }

    // --- delete ---

    #[Test]
    public function it_denies_delete_for_student(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $attempt = ExamAttempt::factory()->create(['user_id' => $user->id]);
        $this->assertFalse($this->policy->delete($user, $attempt));
    }

    #[Test]
    public function it_allows_delete_for_trainer_who_owns_course(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $exam = Exam::factory()->create(['course_id' => $course->id]);
        $attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id]);
        $this->assertTrue($this->policy->delete($trainer, $attempt));
    }

    #[Test]
    public function it_denies_delete_for_trainer_who_does_not_own_course(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $attempt = ExamAttempt::factory()->create();
        $this->assertFalse($this->policy->delete($trainer, $attempt));
    }

    #[Test]
    public function it_allows_delete_for_director_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $attemptOwner = User::factory()->create(['tenant_id' => $tenant->id]);
        $attempt = ExamAttempt::factory()->create(['user_id' => $attemptOwner->id]);
        $this->assertTrue($this->policy->delete($director, $attempt));
    }

    #[Test]
    public function it_allows_delete_for_manager_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $customer->id;
        $manager->save();

        $attemptOwner = User::factory()->create(['customer_id' => $customer->id]);
        $attempt = ExamAttempt::factory()->create(['user_id' => $attemptOwner->id]);
        $this->assertTrue($this->policy->delete($manager, $attempt));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function it_allows_delete_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $attempt = ExamAttempt::factory()->create();
        $this->assertTrue($this->policy->delete($user, $attempt));
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }
}
