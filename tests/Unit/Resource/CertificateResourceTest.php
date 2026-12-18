<?php

namespace Resource;

use App\Enums\RoleNames;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateResourceTest extends TestCase
{
    private const PERSONAL_KEYS = ['email', 'user_doc', 'phone', 'voucher', 'professional_register'];

    private const HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private const USER_KEYS = [
        'id', 'name', 'email', 'user_doc',
        'voucher', 'phone', 'email_verified_at', 'created_at', 'updated_at',
    ];

    private const COURSE_KEYS = [
        'id', 'name', 'price', 'workload', 'thumbnail_path', 'video_path', 'certificate_validity_months',
        'course_dependency_id', 'training_id', 'created_by', 'instructor_id', 'supervisor_id',
        'created_at', 'updated_at',
    ];

    private function certificateSupervisedBy(User $supervisor, array $userAttributes = []): Certificate
    {
        $student = User::factory()->withRole(RoleNames::STUDENT->value)->create($userAttributes);
        $course = Course::factory()->create(['supervisor_id' => $supervisor->id]);

        return Certificate::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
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
        ];
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function list_returns_user_and_course_with_only_the_nested_fields(string $role)
    {
        $viewer = $this->authenticatedUser($role);
        Certificate::factory()->create();

        $response = $this->actingAs($viewer)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertSuccessful();
        $item = $response->json('data.0');
        $this->assertEqualsCanonicalizing(self::USER_KEYS, array_keys($item['user']));
        $this->assertEqualsCanonicalizing(self::COURSE_KEYS, array_keys($item['course']));
    }

    #[Test]
    #[DataProvider('adminRoles')]
    public function show_returns_user_and_course_with_only_the_nested_fields(string $role)
    {
        $viewer = $this->authenticatedUser($role);
        $certificate = Certificate::factory()->create();

        $response = $this->actingAs($viewer)->getJson("/api/certificate/{$certificate->id}", self::HEADERS);

        $response->assertSuccessful();
        $this->assertEqualsCanonicalizing(self::USER_KEYS, array_keys($response->json('data.user')));
        $this->assertEqualsCanonicalizing(self::COURSE_KEYS, array_keys($response->json('data.course')));
    }

    #[Test]
    public function the_payload_does_not_serialize_raw_model_attributes()
    {
        $viewer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $certificate = Certificate::factory()->create();

        $response = $this->actingAs($viewer)->getJson("/api/certificate/{$certificate->id}", self::HEADERS);

        $response->assertSuccessful();
        foreach (['password', 'remember_token', 'deleted_at', 'tenant', 'roles'] as $key) {
            $this->assertArrayNotHasKey($key, $response->json('data.user'));
        }
        foreach (['is_active', 'deleted_at', 'nodes', 'training'] as $key) {
            $this->assertArrayNotHasKey($key, $response->json('data.course'));
        }
    }

    #[Test]
    public function the_certificate_keeps_its_own_fields()
    {
        $viewer = $this->authenticatedUser(RoleNames::ADMIN->value);
        $certificate = Certificate::factory()->create();

        $response = $this->actingAs($viewer)->getJson("/api/certificate/{$certificate->id}", self::HEADERS);

        $response->assertSuccessful();
        $this->assertEqualsCanonicalizing(
            ['id', 'certificate_hash', 'user', 'course', 'due_date', 'created_at', 'updated_at', 'deleted_at'],
            array_keys($response->json('data'))
        );
        $this->assertSame($certificate->certificate_hash, $response->json('data.certificate_hash'));
    }

    #[Test]
    public function a_student_listing_certificates_receives_their_own_data()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        Certificate::factory()->create(['user_id' => $student->id]);

        $response = $this->actingAs($student)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertSuccessful();
        $this->assertSame($student->id, $response->json('data.0.user.id'));
        $this->assertSame($student->email, $response->json('data.0.user.email'));
        $this->assertSame($student->user_doc, $response->json('data.0.user.user_doc'));
    }

    #[Test]
    public function a_student_listing_certificates_receives_no_personal_data_of_other_users()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $own = Certificate::factory()->create(['user_id' => $student->id]);
        Certificate::factory()->create();

        $response = $this->actingAs($student)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertSuccessful();
        foreach ($response->json('data') as $item) {
            if ($item['user']['id'] === $student->id) {
                continue;
            }
            foreach (self::PERSONAL_KEYS as $key) {
                $this->assertArrayNotHasKey($key, $item['user']);
            }
        }
        $this->assertContains($own->id, array_column($response->json('data'), 'id'));
    }

    #[Test]
    #[DataProvider('supervisorRoles')]
    public function a_supervisor_does_not_receive_personal_data_of_the_certified_student(string $role)
    {
        $supervisor = $this->authenticatedUser($role);
        $certificate = $this->certificateSupervisedBy($supervisor, ['tenant_id' => Tenant::factory()->create()->id]);

        $response = $this->actingAs($supervisor)->getJson("/api/certificate/{$certificate->id}", self::HEADERS);

        $response->assertSuccessful();
        $this->assertSame($certificate->user_id, $response->json('data.user.id'));
        foreach (self::PERSONAL_KEYS as $key) {
            $this->assertArrayNotHasKey($key, $response->json('data.user'));
        }
    }

    #[Test]
    public function a_supervisor_listing_certificates_does_not_receive_personal_data_of_students()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $this->certificateSupervisedBy($trainer);

        $response = $this->actingAs($trainer)->getJson('/api/certificate/list', self::HEADERS);

        $response->assertSuccessful();
        $this->assertNotEmpty($response->json('data'));
        foreach ($response->json('data') as $item) {
            foreach (self::PERSONAL_KEYS as $key) {
                $this->assertArrayNotHasKey($key, $item['user']);
            }
        }
    }
}
