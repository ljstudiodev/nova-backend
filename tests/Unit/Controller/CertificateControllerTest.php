<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateControllerTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private const RESOURCE_STRUCTURE = [
        'id',
        'certificate_hash',
        'user',
        'course',
        'due_date',
        'created_at',
        'updated_at',
        'deleted_at',
    ];

    /**
     * Certificado de um curso supervisionado pelo usuário informado.
     */
    private function certificateSupervisedBy(User $supervisor, array $attributes = []): Certificate
    {
        $course = Course::factory()->create(['supervisor_id' => $supervisor->id]);

        return Certificate::factory()->create(['course_id' => $course->id] + $attributes);
    }

    public static function supervisorRoles(): array
    {
        return [
            'trainer' => [RoleNames::TRAINER->value],
            'manager' => [RoleNames::MANAGER->value],
            'director' => [RoleNames::DIRECTOR->value],
        ];
    }

    public static function adminRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin' => [RoleNames::ADMIN->value],
        ];
    }

    // ==================================================================
    // GET /api/certificate/list
    // ==================================================================

    #[Test]
    #[DataProvider('adminRoles')]
    public function list_returns_every_active_certificate_for_admin_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        Certificate::factory()->count(3)->create();
        Certificate::factory()->legacy()->create();

        $response = $this->actingAs($user)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['*' => self::RESOURCE_STRUCTURE]]);
        $this->assertCount(3, $response->json('data'));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function list_returns_only_certificates_of_courses_the_user_supervises(string $role)
    {
        $user = $this->authenticatedUser($role);
        $mine = $this->certificateSupervisedBy($user);
        Certificate::factory()->count(2)->create();

        $response = $this->actingAs($user)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertStatus(200);
        $this->assertSame([$mine->id], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function list_ignores_a_supervisor_id_sent_by_a_supervisor_role(string $role)
    {
        $user = $this->authenticatedUser($role);
        $other = User::factory()->create();
        $mine = $this->certificateSupervisedBy($user);
        $this->certificateSupervisedBy($other);

        $response = $this->actingAs($user)->getJson("/api/certificate/list?supervisor_id={$other->id}", self::HEADERS);

        $response->assertStatus(200);
        $this->assertSame([$mine->id], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function list_lets_an_admin_filter_by_supervisor()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $supervisor = User::factory()->create();
        $mine = $this->certificateSupervisedBy($supervisor);
        Certificate::factory()->create();

        $response = $this->actingAs($admin)->getJson("/api/certificate/list?supervisor_id={$supervisor->id}", self::HEADERS);

        $response->assertStatus(200);
        $this->assertSame([$mine->id], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function list_returns_only_legacy_certificates_when_is_active_is_false()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        Certificate::factory()->create();
        $legacy = Certificate::factory()->legacy()->create();

        $response = $this->actingAs($admin)->getJson('/api/certificate/list?is_active=0', self::HEADERS);

        $response->assertStatus(200);
        $this->assertSame([$legacy->id], collect($response->json('data'))->pluck('id')->all());
        $this->assertNotNull($response->json('data.0.deleted_at'));
    }

    #[Test]
    public function list_filters_by_user_and_by_course()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = Certificate::factory()->create();
        Certificate::factory()->count(2)->create();

        $byUser = $this->actingAs($admin)->getJson("/api/certificate/list?user_id={$target->user_id}", self::HEADERS);
        $byCourse = $this->actingAs($admin)->getJson("/api/certificate/list?course_id={$target->course_id}", self::HEADERS);

        $this->assertSame([$target->id], collect($byUser->json('data'))->pluck('id')->all());
        $this->assertSame([$target->id], collect($byCourse->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function list_filters_by_an_array_of_user_ids()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $a = Certificate::factory()->create();
        $b = Certificate::factory()->create();
        Certificate::factory()->create();

        $response = $this->actingAs($admin)->getJson(
            "/api/certificate/list?user_id[]={$a->user_id}&user_id[]={$b->user_id}",
            self::HEADERS
        );

        $response->assertStatus(200);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function list_filters_by_an_array_of_course_ids()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $a = Certificate::factory()->create();
        $b = Certificate::factory()->create();
        Certificate::factory()->create();

        $response = $this->actingAs($admin)->getJson(
            "/api/certificate/list?course_id[]={$a->course_id}&course_id[]={$b->course_id}",
            self::HEADERS
        );

        $response->assertStatus(200);
        $this->assertEqualsCanonicalizing([$a->id, $b->id], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function list_rejects_an_array_with_non_integer_ids()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->getJson('/api/certificate/list?user_id[]=1&user_id[]=abc', self::HEADERS)
            ->assertStatus(422);
    }

    #[Test]
    public function list_still_returns_certificates_of_soft_deleted_courses_to_their_supervisor()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $certificate = $this->certificateSupervisedBy($trainer);
        $certificate->course->delete();

        $response = $this->actingAs($trainer)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertStatus(200);
        $this->assertSame([$certificate->id], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function list_paginates_with_the_given_per_page()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        Certificate::factory()->count(5)->create();

        $response = $this->actingAs($admin)->getJson('/api/certificate/list?perPage=2', self::HEADERS);

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
        $this->assertSame(5, $response->json('meta.total'));
    }

    #[Test]
    public function list_returns_every_certificate_when_per_page_is_all()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        Certificate::factory()->count(12)->create();

        $response = $this->actingAs($admin)->getJson('/api/certificate/list?perPage=all', self::HEADERS);

        $response->assertStatus(200);
        $this->assertCount(12, $response->json('data'));
        $this->assertNull($response->json('meta'));
    }

    #[Test]
    public function list_orders_by_the_given_column_and_direction()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $first = Certificate::factory()->create();
        $second = Certificate::factory()->create();

        $response = $this->actingAs($admin)->getJson('/api/certificate/list?orderColumn=id&orderDirection=DESC', self::HEADERS);

        $this->assertSame([$second->id, $first->id], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    #[DataProvider('invalidListFilters')]
    public function list_validates_the_filters(string $query)
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $response = $this->actingAs($admin)->getJson("/api/certificate/list?$query", self::HEADERS);

        $response->assertStatus(422);
    }

    public static function invalidListFilters(): array
    {
        return [
            'unknown order column' => ['orderColumn=certificate_hash'],
            'invalid direction' => ['orderDirection=sideways'],
            'invalid per page' => ['perPage=0'],
            'certificate hash is prohibited' => ['certificate_hash=abc'],
            'unknown supervisor' => ['supervisor_id=999999'],
            'non boolean is_active' => ['is_active=maybe'],
            'non integer user' => ['user_id=abc'],
            'non integer course' => ['course_id=abc'],
            'course array with non integer' => ['course_id[]=1&course_id[]=abc'],
        ];
    }

    #[Test]
    public function list_returns_only_the_students_own_active_certificates()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $own = Certificate::factory()->count(2)->create(['user_id' => $student->id]);
        Certificate::factory()->legacy()->create(['user_id' => $student->id]);
        Certificate::factory()->count(3)->create();

        $response = $this->actingAs($student)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['*' => self::RESOURCE_STRUCTURE]]);
        $this->assertEqualsCanonicalizing($own->pluck('id')->all(), array_column($response->json('data'), 'id'));
        $this->assertNotEmpty($response->json('data.0.certificate_hash'));
        $this->assertArrayHasKey('id', $response->json('data.0.course'));
        $this->assertArrayHasKey('name', $response->json('data.0.course'));
    }

    #[Test]
    public function list_ignores_a_user_id_sent_by_the_student()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $own = Certificate::factory()->create(['user_id' => $student->id]);
        $other = Certificate::factory()->create();

        $single = $this->actingAs($student)->getJson("/api/certificate/list?user_id={$other->user_id}", self::HEADERS);
        $multiple = $this->actingAs($student)->getJson(
            "/api/certificate/list?user_id[]={$other->user_id}&user_id[]={$student->id}",
            self::HEADERS
        );

        foreach ([$single, $multiple] as $response) {
            $response->assertStatus(200);
            $this->assertSame([$own->id], array_column($response->json('data'), 'id'));
        }
    }

    #[Test]
    public function list_returns_only_the_students_own_legacy_certificates_when_inactive()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        Certificate::factory()->create(['user_id' => $student->id]);
        $ownLegacy = Certificate::factory()->legacy()->create(['user_id' => $student->id]);
        Certificate::factory()->legacy()->create();

        $response = $this->actingAs($student)->getJson('/api/certificate/list?is_active=0', self::HEADERS);

        $response->assertStatus(200);
        $this->assertSame([$ownLegacy->id], array_column($response->json('data'), 'id'));
        $this->assertNotNull($response->json('data.0.deleted_at'));
    }

    #[Test]
    public function list_returns_an_empty_page_for_a_student_without_certificates()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        Certificate::factory()->count(2)->create();

        $response = $this->actingAs($student)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertStatus(200);
        $this->assertCount(0, $response->json('data'));
    }

    #[Test]
    public function list_still_scopes_non_student_roles_as_before()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $mine = $this->certificateSupervisedBy($trainer);
        $this->certificateSupervisedBy(User::factory()->create());

        $response = $this->actingAs($trainer)->getJson('/api/certificate/list', self::HEADERS);

        $this->assertSame([$mine->id], array_column($response->json('data'), 'id'));
    }

    #[Test]
    public function list_requires_authentication()
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/certificate/list', ['Accept' => 'application/json'])->assertStatus(401);
    }

    // ==================================================================
    // GET /api/certificate/{id}
    // ==================================================================

    #[Test]
    #[DataProvider('adminRoles')]
    public function show_returns_any_certificate_for_admin_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $response = $this->actingAs($user)->getJson("/api/certificate/{$certificate->id}", self::HEADERS);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => self::RESOURCE_STRUCTURE]);
        $this->assertSame($certificate->id, $response->json('data.id'));
        $this->assertSame($certificate->certificate_hash, $response->json('data.certificate_hash'));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function show_returns_the_certificate_to_the_supervisor_of_the_course(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = $this->certificateSupervisedBy($user);

        $this->actingAs($user)->getJson("/api/certificate/{$certificate->id}", self::HEADERS)
            ->assertStatus(200);
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function show_is_forbidden_to_a_supervisor_role_of_another_course(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->actingAs($user)->getJson("/api/certificate/{$certificate->id}", self::HEADERS)
            ->assertStatus(403);
    }

    #[Test]
    public function show_is_forbidden_for_students()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create(['user_id' => $student->id]);

        $this->actingAs($student)->getJson("/api/certificate/{$certificate->id}", self::HEADERS)
            ->assertStatus(403);
    }

    #[Test]
    public function show_returns_a_legacy_certificate_with_its_deleted_at()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $legacy = Certificate::factory()->legacy()->create();

        $response = $this->actingAs($admin)->getJson("/api/certificate/{$legacy->id}", self::HEADERS);

        $response->assertStatus(200);
        $this->assertNotNull($response->json('data.deleted_at'));
    }

    #[Test]
    public function show_returns_the_requested_certificate_and_not_the_first_one()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        Certificate::factory()->create();
        $second = Certificate::factory()->create();

        $response = $this->actingAs($admin)->getJson("/api/certificate/{$second->id}", self::HEADERS);

        $this->assertSame($second->id, $response->json('data.id'));
    }

    #[Test]
    public function show_returns_404_for_an_unknown_certificate()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->getJson('/api/certificate/999999', self::HEADERS)->assertStatus(404);
    }

    #[Test]
    public function show_requires_authentication()
    {
        $this->app['auth']->forgetGuards();
        $certificate = Certificate::factory()->create();

        $this->getJson("/api/certificate/{$certificate->id}", ['Accept' => 'application/json'])->assertStatus(401);
    }

    // ==================================================================
    // PUT /api/certificate/{id}
    // ==================================================================

    #[Test]
    #[DataProvider('adminRoles')]
    public function update_changes_the_due_date_for_admin_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $response = $this->actingAs($user)->patchJson(
            "/api/certificate/{$certificate->id}",
            ['due_date' => '2030-05-05 08:00:00'],
            self::HEADERS
        );

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => self::RESOURCE_STRUCTURE]);
        $this->assertDatabaseHas('certificates', ['id' => $certificate->id, 'due_date' => '2030-05-05 08:00:00']);
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function update_changes_the_due_date_for_the_supervisor_of_the_course(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = $this->certificateSupervisedBy($user);

        $this->actingAs($user)->patchJson(
            "/api/certificate/{$certificate->id}",
            ['due_date' => '2030-05-05 08:00:00'],
            self::HEADERS
        )->assertStatus(200);

        $this->assertDatabaseHas('certificates', ['id' => $certificate->id, 'due_date' => '2030-05-05 08:00:00']);
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function update_is_forbidden_to_a_supervisor_role_of_another_course(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create(['due_date' => '2027-01-01 00:00:00']);

        $this->actingAs($user)->patchJson(
            "/api/certificate/{$certificate->id}",
            ['due_date' => '2030-05-05 08:00:00'],
            self::HEADERS
        )->assertStatus(403);

        $this->assertDatabaseHas('certificates', ['id' => $certificate->id, 'due_date' => '2027-01-01 00:00:00']);
    }

    #[Test]
    public function update_is_forbidden_for_students()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create(['user_id' => $student->id]);

        $this->actingAs($student)->patchJson(
            "/api/certificate/{$certificate->id}",
            ['due_date' => '2030-05-05 08:00:00'],
            self::HEADERS
        )->assertStatus(403);
    }

    #[Test]
    public function update_rejects_an_empty_body_with_400()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $certificate = Certificate::factory()->create();

        $this->actingAs($admin)->patchJson("/api/certificate/{$certificate->id}", [], self::HEADERS)
            ->assertStatus(400);
    }

    #[Test]
    #[DataProvider('prohibitedUpdateFields')]
    public function update_prohibits_changing_identity_and_system_fields(string $field)
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $certificate = Certificate::factory()->create();
        $value = match ($field) {
            'user_id' => User::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'is_active' => true,
            default => 'forced-hash',
        };

        $response = $this->actingAs($admin)->patchJson(
            "/api/certificate/{$certificate->id}",
            ['due_date' => '2030-05-05 08:00:00', $field => $value],
            self::HEADERS
        );

        $response->assertStatus(422);
        $this->assertSame($this->missingFieldMessage($field), $response->json('data.message'));
    }

    public static function prohibitedUpdateFields(): array
    {
        return [
            'user_id' => ['user_id'],
            'course_id' => ['course_id'],
            'certificate_hash' => ['certificate_hash'],
            'is_active' => ['is_active'],
        ];
    }

    #[Test]
    public function update_rejects_an_invalid_due_date()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $certificate = Certificate::factory()->create();

        $this->actingAs($admin)->patchJson(
            "/api/certificate/{$certificate->id}",
            ['due_date' => 'not-a-date'],
            self::HEADERS
        )->assertStatus(422);
    }

    #[Test]
    public function update_does_not_change_the_supervisor_of_the_course()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $certificate = Certificate::factory()->create();
        $originalSupervisor = $certificate->course->supervisor_id;
        $newSupervisor = User::factory()->create();

        $this->actingAs($admin)->patchJson(
            "/api/certificate/{$certificate->id}",
            ['due_date' => '2030-05-05 08:00:00', 'supervisor_id' => $newSupervisor->id],
            self::HEADERS
        )->assertStatus(200);

        $this->assertSame($originalSupervisor, $certificate->course->fresh()->supervisor_id);
    }

    #[Test]
    public function update_returns_409_for_a_legacy_certificate()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $certificate = Certificate::factory()->legacy()->create();

        $response = $this->actingAs($admin)->patchJson(
            "/api/certificate/{$certificate->id}",
            ['due_date' => '2030-05-05 08:00:00'],
            self::HEADERS
        );

        $response->assertStatus(409);
        $this->assertSame("Certificate {$certificate->id} is already deleted.", $response->json('data.message'));
    }

    #[Test]
    public function update_returns_404_for_an_unknown_certificate()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->patchJson('/api/certificate/999999', ['due_date' => '2030-05-05 08:00:00'], self::HEADERS)
            ->assertStatus(404);
    }

    // ==================================================================
    // DELETE /api/certificate/{id}
    // ==================================================================

    #[Test]
    #[DataProvider('adminRoles')]
    public function delete_soft_deletes_the_certificate_for_admin_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->actingAs($user)->deleteJson("/api/certificate/{$certificate->id}", [], self::HEADERS)
            ->assertStatus(204);

        $this->assertSoftDeleted('certificates', ['id' => $certificate->id]);
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function delete_soft_deletes_the_certificate_for_the_supervisor_of_the_course(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = $this->certificateSupervisedBy($user);

        $this->actingAs($user)->deleteJson("/api/certificate/{$certificate->id}", [], self::HEADERS)
            ->assertStatus(204);

        $this->assertSoftDeleted('certificates', ['id' => $certificate->id]);
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function delete_is_forbidden_to_a_supervisor_role_of_another_course(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->actingAs($user)->deleteJson("/api/certificate/{$certificate->id}", [], self::HEADERS)
            ->assertStatus(403);

        $this->assertNotSoftDeleted('certificates', ['id' => $certificate->id]);
    }

    #[Test]
    public function delete_is_forbidden_for_students()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create(['user_id' => $student->id]);

        $this->actingAs($student)->deleteJson("/api/certificate/{$certificate->id}", [], self::HEADERS)
            ->assertStatus(403);

        $this->assertNotSoftDeleted('certificates', ['id' => $certificate->id]);
    }

    #[Test]
    public function delete_returns_409_for_a_certificate_that_is_already_legacy()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $certificate = Certificate::factory()->legacy()->create();

        $response = $this->actingAs($admin)->deleteJson("/api/certificate/{$certificate->id}", [], self::HEADERS);

        $response->assertStatus(409);
        $this->assertSame("Certificate {$certificate->id} is already deleted.", $response->json('data.message'));
    }

    #[Test]
    public function delete_returns_404_for_an_unknown_certificate()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->deleteJson('/api/certificate/999999', [], self::HEADERS)->assertStatus(404);
    }

    #[Test]
    public function delete_requires_authentication()
    {
        $this->app['auth']->forgetGuards();
        $certificate = Certificate::factory()->create();

        $this->deleteJson("/api/certificate/{$certificate->id}", [], ['Accept' => 'application/json'])->assertStatus(401);
    }

    // ==================================================================
    // GET /api/certificate/get-certificate/{id}  (PDF autenticado)
    // ==================================================================

    #[Test]
    public function get_certificate_lets_the_student_download_his_own_pdf()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create(['user_id' => $student->id]);

        $response = $this->actingAs($student)->get("/api/certificate/get-certificate/{$certificate->id}", self::HEADERS);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    #[Test]
    public function get_certificate_is_forbidden_to_a_student_for_the_certificate_of_someone_else()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->create();

        $this->actingAs($student)->getJson("/api/certificate/get-certificate/{$certificate->id}", self::HEADERS)
            ->assertStatus(403);
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function get_certificate_lets_the_supervisor_download_the_pdf(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = $this->certificateSupervisedBy($user);

        $response = $this->actingAs($user)->get("/api/certificate/get-certificate/{$certificate->id}", self::HEADERS);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function get_certificate_is_forbidden_to_a_supervisor_role_of_another_course(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->actingAs($user)->getJson("/api/certificate/get-certificate/{$certificate->id}", self::HEADERS)
            ->assertStatus(403);
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function get_certificate_lets_admin_roles_download_any_pdf(string $role)
    {
        $user = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $this->actingAs($user)->get("/api/certificate/get-certificate/{$certificate->id}", self::HEADERS)
            ->assertStatus(200)
            ->assertHeader('Content-Type', 'application/pdf');
    }

    #[Test]
    public function get_certificate_still_generates_the_pdf_of_a_legacy_certificate()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $certificate = Certificate::factory()->legacy()->create(['user_id' => $student->id]);

        $response = $this->actingAs($student)->get("/api/certificate/get-certificate/{$certificate->id}", self::HEADERS);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    #[Test]
    public function get_certificate_does_not_require_a_request_body()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $certificate = Certificate::factory()->create();

        // Regressão: a rota GET chamava validateNonEmptyBody e sempre devolvia 400.
        $this->actingAs($admin)->get("/api/certificate/get-certificate/{$certificate->id}", self::HEADERS)
            ->assertStatus(200);
    }

    #[Test]
    public function get_certificate_returns_404_for_an_unknown_certificate()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->getJson('/api/certificate/get-certificate/999999', self::HEADERS)->assertStatus(404);
    }

    #[Test]
    public function get_certificate_requires_authentication()
    {
        $this->app['auth']->forgetGuards();
        $certificate = Certificate::factory()->create();

        $this->getJson("/api/certificate/get-certificate/{$certificate->id}", ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    #[Test]
    public function the_certificate_routes_require_the_authorization_header()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->getJson('/api/certificate/list', ['Accept' => 'application/json'])->assertStatus(400);
    }

    // ==================================================================
    // Rota de criação removida: o sistema emite os certificados
    // ==================================================================

    #[Test]
    public function there_is_no_public_endpoint_to_create_certificates()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $course = Course::factory()->create();

        $response = $this->actingAs($admin)->postJson('/api/certificate/create', [
            'user_id' => User::factory()->create()->id,
            'course_id' => $course->id,
        ], self::HEADERS);

        $this->assertContains($response->getStatusCode(), [404, 405]);
        $this->assertDatabaseCount('certificates', 0);
    }
}
