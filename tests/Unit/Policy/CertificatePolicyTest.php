<?php

namespace Policy;

use App\Enums\RoleNames;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use App\Policies\CertificatePolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificatePolicyTest extends TestCase
{
    private CertificatePolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new CertificatePolicy();
    }

    /**
     * Certificado de um curso supervisionado por $supervisor.
     */
    private function certificateSupervisedBy(User $supervisor, ?User $student = null): Certificate
    {
        $course = Course::factory()->create(['supervisor_id' => $supervisor->id]);

        return Certificate::factory()->create([
            'course_id' => $course->id,
            'user_id' => ($student ?? User::factory()->create())->id,
        ]);
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin' => [RoleNames::ADMIN->value],
        ];
    }

    public static function supervisorRoles(): array
    {
        return [
            'trainer' => [RoleNames::TRAINER->value],
            'manager' => [RoleNames::MANAGER->value],
            'director' => [RoleNames::DIRECTOR->value],
        ];
    }

    public static function staffRoles(): array
    {
        return self::adminRoles() + self::supervisorRoles();
    }

    // ------------------------------------------------------------------
    // show
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('adminRoles')]
    public function show_allows_admin_roles_for_any_certificate(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->assertTrue($this->policy->show($user, $certificate));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function show_allows_the_supervisor_of_the_course(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $certificate = $this->certificateSupervisedBy($user);

        $this->assertTrue($this->policy->show($user, $certificate));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function show_denies_a_supervisor_role_that_does_not_supervise_the_course(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->assertFalse($this->policy->show($user, $certificate));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function show_denies_the_instructor_when_he_is_not_the_supervisor(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $course = Course::factory()->create(['instructor_id' => $user->id]);
        $certificate = Certificate::factory()->create(['course_id' => $course->id]);

        $this->assertFalse($this->policy->show($user, $certificate));
    }

    #[Test]
    public function show_allows_the_student_to_see_his_own_certificate(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create(['user_id' => $student->id]);

        $this->assertTrue($this->policy->show($student, $certificate));
    }

    #[Test]
    public function show_denies_the_student_for_a_certificate_of_someone_else(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create();

        $this->assertFalse($this->policy->show($student, $certificate));
    }

    #[Test]
    public function show_allows_the_owner_of_a_legacy_certificate(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->legacy()->create(['user_id' => $student->id]);

        $this->assertTrue($this->policy->show($student, $certificate));
    }

    // ------------------------------------------------------------------
    // list
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('staffRoles')]
    public function list_allows_every_staff_role(string $role): void
    {
        $this->assertTrue($this->policy->list($this->authenticatedUser($role)));
    }

    #[Test]
    public function list_allows_the_student(): void
    {
        $this->assertTrue($this->policy->list($this->authenticatedUser(RoleNames::STUDENT->value)));
    }

    // ------------------------------------------------------------------
    // update / delete (mesmas regras de ownership)
    // ------------------------------------------------------------------

    #[Test]
    #[DataProvider('adminRoles')]
    public function update_and_delete_allow_admin_roles_for_any_certificate(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->assertTrue($this->policy->update($user, $certificate));
        $this->assertTrue($this->policy->delete($user, $certificate));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function update_and_delete_allow_the_supervisor_of_the_course(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $certificate = $this->certificateSupervisedBy($user);

        $this->assertTrue($this->policy->update($user, $certificate));
        $this->assertTrue($this->policy->delete($user, $certificate));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function update_and_delete_deny_a_supervisor_role_for_a_course_supervised_by_someone_else(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->assertFalse($this->policy->update($user, $certificate));
        $this->assertFalse($this->policy->delete($user, $certificate));
    }

    #[Test]
    public function update_and_delete_deny_the_student_even_for_his_own_certificate(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create(['user_id' => $student->id]);

        $this->assertFalse($this->policy->update($student, $certificate));
        $this->assertFalse($this->policy->delete($student, $certificate));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function the_supervisor_keeps_access_when_the_course_was_soft_deleted(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $certificate = $this->certificateSupervisedBy($user);
        $certificate->course->delete();
        $certificate = Certificate::find($certificate->id);

        $this->assertTrue($this->policy->show($user, $certificate));
        $this->assertTrue($this->policy->update($user, $certificate));
        $this->assertTrue($this->policy->delete($user, $certificate));
    }

    #[Test]
    public function a_user_without_a_role_has_no_access(): void
    {
        $user = User::factory()->create();
        $certificate = Certificate::factory()->create();

        $this->assertFalse($this->policy->show($user, $certificate));
        $this->assertFalse($this->policy->update($user, $certificate));
        $this->assertFalse($this->policy->delete($user, $certificate));
    }

    // ------------------------------------------------------------------
    // Integração com o Gate
    // ------------------------------------------------------------------

    #[Test]
    public function the_policy_is_resolved_by_the_gate_for_the_certificate_model(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create();

        $this->assertTrue($admin->can('show', $certificate));
        $this->assertFalse($student->can('show', $certificate));
        $this->assertTrue($admin->can('list', Certificate::class));
        $this->assertTrue($student->can('list', Certificate::class));
    }
}
