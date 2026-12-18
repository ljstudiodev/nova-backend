<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Certificate;
use App\Models\Course;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Certificado cujo curso foi apagado (soft delete): o aluno continua com direito ao documento.
 */
class CertificateDeletedCourseTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    #[Test]
    public function the_student_can_still_download_the_pdf_after_the_course_was_soft_deleted()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $certificate = Certificate::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);
        $course->delete();

        $response = $this->actingAs($student)->get("/api/certificate/get-certificate/{$certificate->id}", self::HEADERS);

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    #[Test]
    public function the_public_pdf_still_works_after_the_course_was_soft_deleted()
    {
        $course = Course::factory()->create();
        $certificate = Certificate::factory()->create(['course_id' => $course->id]);
        $course->delete();

        $this->get("/api/certificate-by-hash/{$certificate->certificate_hash}", ['Accept' => 'application/json'])
            ->assertStatus(200);
    }

    #[Test]
    public function an_admin_can_still_list_and_show_certificates_of_a_soft_deleted_course()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $course = Course::factory()->create();
        $certificate = Certificate::factory()->create(['course_id' => $course->id]);
        $course->delete();

        $this->actingAs($admin)->getJson('/api/certificate/list', self::HEADERS)->assertStatus(200);
        $this->actingAs($admin)->getJson("/api/certificate/{$certificate->id}", self::HEADERS)->assertStatus(200);
    }

    #[Test]
    public function the_supervisor_can_still_see_a_certificate_of_a_soft_deleted_course()
    {
        $supervisor = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['supervisor_id' => $supervisor->id]);
        $certificate = Certificate::factory()->create(['course_id' => $course->id]);
        $course->delete();

        $this->actingAs($supervisor)->getJson("/api/certificate/{$certificate->id}", self::HEADERS)->assertStatus(200);
    }
}
