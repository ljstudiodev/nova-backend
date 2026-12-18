<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Training;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * certificate_validity_months nos endpoints de curso.
 *
 * As requests de curso precisam carregar sem erro fatal do PHP (se não carregarem, o teste falha).
 */
class CourseCertificateValidityControllerTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['CourseCreateRequest', 'CourseListRequest', 'CourseUpdateRequest'] as $request) {
            $script = sprintf(
                'require %s; class_exists(%s);',
                var_export(base_path('vendor/autoload.php'), true),
                var_export("App\\Http\\Requests\\Course\\$request", true)
            );
            exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script) . ' 2>&1', $output, $exitCode);

            $this->assertSame(0, $exitCode, "$request não carrega (erro fatal do PHP): " . trim(implode(' ', $output)));
        }
    }

    private function createPayload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Curso ' . uniqid(),
            'training_id' => Training::factory()->create()->id,
            'instructor_id' => User::factory()->withRole(RoleNames::TRAINER->value)->create()->id,
            'supervisor_id' => User::factory()->withRole(RoleNames::ADMIN->value)->create()->id,
            'price' => 100,
            'workload' => 40,
        ];
    }

    #[Test]
    public function an_admin_creates_a_course_with_a_certificate_validity()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $response = $this->actingAs($admin)->postJson(
            '/api/courses/create',
            $this->createPayload(['certificate_validity_months' => 12]),
            self::HEADERS
        );

        $response->assertStatus(201);
        $this->assertSame(12, $response->json('data.certificate_validity_months'));
        $this->assertDatabaseHas('courses', ['certificate_validity_months' => 12]);
    }

    #[Test]
    public function a_course_created_without_the_validity_never_expires()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $response = $this->actingAs($admin)->postJson('/api/courses/create', $this->createPayload(), self::HEADERS);

        $response->assertStatus(201);
        $this->assertNull($response->json('data.certificate_validity_months'));
    }

    #[Test]
    public function creating_a_course_rejects_a_non_positive_validity()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        foreach ([0, -3] as $months) {
            $this->actingAs($admin)->postJson(
                '/api/courses/create',
                $this->createPayload(['certificate_validity_months' => $months]),
                self::HEADERS
            )->assertStatus(422);
        }
    }

    #[Test]
    public function creating_a_course_rejects_a_non_numeric_validity()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->postJson(
            '/api/courses/create',
            $this->createPayload(['certificate_validity_months' => 'forever']),
            self::HEADERS
        )->assertStatus(422);
    }

    #[Test]
    public function an_admin_updates_the_certificate_validity_of_a_course()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $course = Course::factory()->create(['certificate_validity_months' => 6]);

        $response = $this->actingAs($admin)->patchJson(
            "/api/courses/{$course->id}",
            ['certificate_validity_months' => 24],
            self::HEADERS
        );

        $response->assertStatus(200);
        $this->assertSame(24, $response->json('data.certificate_validity_months'));
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'certificate_validity_months' => 24]);
    }

    #[Test]
    public function updating_the_validity_does_not_change_certificates_that_were_already_issued()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $course = Course::factory()->create(['certificate_validity_months' => 6]);
        $certificate = \App\Models\Certificate::factory()->dueAt('2027-04-02 12:00:00')->create(['course_id' => $course->id]);

        $this->actingAs($admin)->patchJson(
            "/api/courses/{$course->id}",
            ['certificate_validity_months' => 60],
            self::HEADERS
        )->assertStatus(200);

        // due_date é um snapshot do momento da emissão.
        $this->assertSame('2027-04-02 12:00:00', $certificate->fresh()->due_date->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function updating_a_course_rejects_a_non_positive_validity()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $course = Course::factory()->create();

        $this->actingAs($admin)->patchJson(
            "/api/courses/{$course->id}",
            ['certificate_validity_months' => 0],
            self::HEADERS
        )->assertStatus(422);
    }

    #[Test]
    public function the_course_list_exposes_the_validity_but_cannot_filter_by_it()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        Course::factory()->create(['certificate_validity_months' => 12, 'is_active' => true]);

        $list = $this->actingAs($admin)->getJson('/api/courses/list', self::HEADERS);
        $filtered = $this->actingAs($admin)->getJson('/api/courses/list?certificate_validity_months=12', self::HEADERS);

        $list->assertStatus(200);
        $this->assertArrayHasKey('certificate_validity_months', $list->json('data.0'));
        $filtered->assertStatus(422);
    }

    #[Test]
    public function the_course_list_can_be_ordered_by_the_validity()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        Course::factory()->create(['certificate_validity_months' => 6, 'is_active' => true]);
        Course::factory()->create(['certificate_validity_months' => 36, 'is_active' => true]);

        $response = $this->actingAs($admin)->getJson(
            '/api/courses/list?orderColumn=certificate_validity_months&orderDirection=DESC',
            self::HEADERS
        );

        $response->assertStatus(200);
        $this->assertSame(36, $response->json('data.0.certificate_validity_months'));
    }
}
