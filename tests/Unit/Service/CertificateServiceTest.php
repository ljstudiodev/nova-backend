<?php

namespace Service;

use App\DTO\Service\CertificateServiceDTO;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\CertificateRepositoryInterface;
use App\Repositories\Implementation\CertificateRepository;
use App\Services\Implementation\CertificateService;
use App\Validators\CertificateValidator;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdf;
use Illuminate\Http\Response;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Tests\TestCase;

class CertificateServiceTest extends TestCase
{
    private function makeService(?CertificateRepositoryInterface $repository = null): CertificateService
    {
        return new CertificateService(
            new CertificateValidator(),
            $repository ?? app()->make(CertificateRepository::class)
        );
    }

    /**
     * Intercepta o Pdf para capturar a view e os dados enviados, sem renderizar o DomPDF.
     */
    private function spyOnPdf(?string &$view, ?array &$data): void
    {
        $pdfMock = Mockery::mock(DomPdf::class);
        $pdfMock->shouldReceive('setPaper')->andReturnSelf();
        $pdfMock->shouldReceive('setOptions')->andReturnSelf();
        $pdfMock->shouldReceive('download')->andReturnUsing(
            fn (string $filename) => new Response('%PDF-mock', 200, [
                'Content-Type' => 'application/pdf',
                'X-Filename' => $filename,
            ])
        );

        Pdf::shouldReceive('loadView')
            ->once()
            ->andReturnUsing(function (string $v, array $d) use (&$view, &$data, $pdfMock) {
                $view = $v;
                $data = $d;
                return $pdfMock;
            });
    }

    // ------------------------------------------------------------------
    // generateCertificate (autenticado)
    // ------------------------------------------------------------------

    #[Test]
    public function it_generates_the_pdf_of_an_active_certificate_with_the_default_template()
    {
        $student = User::factory()->create(['name' => 'Maria Aluna']);
        $instructor = User::factory()->create();
        $supervisor = User::factory()->create();
        $course = Course::factory()->create([
            'name' => 'Curso de Teste',
            'instructor_id' => $instructor->id,
            'supervisor_id' => $supervisor->id,
        ]);
        $certificate = Certificate::factory()->create(['user_id' => $student->id, 'course_id' => $course->id]);

        $this->spyOnPdf($view, $data);

        $response = $this->makeService()->generateCertificate(CertificateServiceDTO::fromArray([]), $certificate->id);

        $this->assertSame('certificates.template', $view);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertTrue($data['student']->is($student));
        $this->assertTrue($data['course']->is($course));
        $this->assertTrue($data['instructor']->is($instructor));
        $this->assertTrue($data['supervisor']->is($supervisor));
        $this->assertSame($certificate->created_at->format('d/m/Y'), $data['created_at']);
        $this->assertSame('nova_Curso de Teste_Maria Aluna_certificate.pdf', $response->headers->get('X-Filename'));
    }

    #[Test]
    public function it_uses_the_legacy_template_for_a_legacy_certificate()
    {
        $certificate = Certificate::factory()->legacy()->create();

        $this->spyOnPdf($view, $data);

        $this->makeService()->generateCertificate(CertificateServiceDTO::fromArray([]), $certificate->id);

        $this->assertSame('certificates.template_legacy', $view);
    }

    #[Test]
    public function it_passes_the_supervisor_tenant_to_the_template()
    {
        $tenant = Tenant::factory()->create();
        $supervisor = User::factory()->create(['tenant_id' => $tenant->id]);
        $course = Course::factory()->create(['supervisor_id' => $supervisor->id]);
        $certificate = Certificate::factory()->create(['course_id' => $course->id]);

        $this->spyOnPdf($view, $data);

        $this->makeService()->generateCertificate(CertificateServiceDTO::fromArray([]), $certificate->id);

        $this->assertTrue($data['tenant']->is($tenant));
    }

    #[Test]
    public function it_passes_a_null_tenant_when_the_supervisor_has_none()
    {
        $supervisor = User::factory()->create(['tenant_id' => null]);
        $course = Course::factory()->create(['supervisor_id' => $supervisor->id]);
        $certificate = Certificate::factory()->create(['course_id' => $course->id]);

        $this->spyOnPdf($view, $data);

        $this->makeService()->generateCertificate(CertificateServiceDTO::fromArray([]), $certificate->id);

        $this->assertNull($data['tenant']);
    }

    #[Test]
    public function it_throws_model_not_found_when_generating_an_unknown_certificate()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->makeService()->generateCertificate(CertificateServiceDTO::fromArray([]), 999999);
    }

    // ------------------------------------------------------------------
    // generatePublicCertificate
    // ------------------------------------------------------------------

    #[Test]
    public function it_generates_the_public_pdf_by_hash()
    {
        $certificate = Certificate::factory()->create();

        $this->spyOnPdf($view, $data);

        $response = $this->makeService()->generatePublicCertificate(
            CertificateServiceDTO::fromArray(['certificate_hash' => $certificate->certificate_hash])
        );

        $this->assertSame('certificates.template', $view);
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertTrue($data['student']->is($certificate->user));
        $this->assertTrue($data['course']->is($certificate->course));
    }

    #[Test]
    public function it_uses_the_legacy_template_for_a_legacy_certificate_in_the_public_route()
    {
        $certificate = Certificate::factory()->legacy()->create();

        $this->spyOnPdf($view, $data);

        $this->makeService()->generatePublicCertificate(
            CertificateServiceDTO::fromArray(['certificate_hash' => $certificate->certificate_hash])
        );

        $this->assertSame('certificates.template_legacy', $view);
    }

    #[Test]
    public function it_rejects_an_unknown_public_hash_with_a_validation_error_and_does_not_render()
    {
        Pdf::shouldReceive('loadView')->never();

        $this->expectException(ValidationException::class);

        $this->makeService()->generatePublicCertificate(
            CertificateServiceDTO::fromArray(['certificate_hash' => 'does-not-exist'])
        );
    }

    // ------------------------------------------------------------------
    // list / show
    // ------------------------------------------------------------------

    #[Test]
    public function it_lists_certificates_through_the_repository()
    {
        Certificate::factory()->count(3)->create();

        $result = $this->makeService()->list(CertificateServiceDTO::fromArray(['perPage' => 'all']));

        $this->assertCount(3, $result);
    }

    #[Test]
    public function it_paginates_the_list_by_default()
    {
        Certificate::factory()->count(2)->create();

        $result = $this->makeService()->list(CertificateServiceDTO::fromArray([]));

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
    }

    #[Test]
    public function it_validates_the_list_filters()
    {
        $this->expectException(ValidationException::class);

        $this->makeService()->list(CertificateServiceDTO::fromArray(['orderColumn' => 'certificate_hash']));
    }

    #[Test]
    public function it_shows_an_active_and_a_legacy_certificate()
    {
        $active = Certificate::factory()->create();
        $legacy = Certificate::factory()->legacy()->create();
        $service = $this->makeService();

        $this->assertTrue($service->show($active->id)->is($active));
        $this->assertTrue($service->show($legacy->id)->is($legacy));
    }

    // ------------------------------------------------------------------
    // create
    // ------------------------------------------------------------------

    #[Test]
    public function it_creates_a_certificate()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $certificate = $this->makeService()->create(CertificateServiceDTO::fromArray([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'due_date' => '2027-01-01 00:00:00',
        ]));

        $this->assertDatabaseHas('certificates', [
            'id' => $certificate->id,
            'user_id' => $user->id,
            'course_id' => $course->id,
        ]);
        $this->assertNotEmpty($certificate->certificate_hash);
    }

    #[Test]
    public function it_rejects_a_duplicated_active_certificate_with_a_validation_error()
    {
        $existing = Certificate::factory()->create();

        $this->expectException(ValidationException::class);

        $this->makeService()->create(CertificateServiceDTO::fromArray([
            'user_id' => $existing->user_id,
            'course_id' => $existing->course_id,
        ]));
    }

    #[Test]
    public function it_creates_a_new_certificate_when_the_previous_one_is_legacy()
    {
        $legacy = Certificate::factory()->legacy()->create();

        $renewed = $this->makeService()->create(CertificateServiceDTO::fromArray([
            'user_id' => $legacy->user_id,
            'course_id' => $legacy->course_id,
        ]));

        $this->assertNotSame($legacy->id, $renewed->id);
        $this->assertFalse($renewed->trashed());
    }

    #[Test]
    public function it_does_not_create_when_the_payload_is_invalid()
    {
        $repository = Mockery::mock(CertificateRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        try {
            $this->makeService($repository)->create(CertificateServiceDTO::fromArray(['user_id' => 999999, 'course_id' => 999999]));
            $this->fail('Esperado ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('user_id', $e->errors());
            $this->assertArrayHasKey('course_id', $e->errors());
        }
    }

    // ------------------------------------------------------------------
    // update
    // ------------------------------------------------------------------

    #[Test]
    public function it_updates_the_due_date_of_an_active_certificate()
    {
        $certificate = Certificate::factory()->create();

        $updated = $this->makeService()->update(
            CertificateServiceDTO::fromArray(['due_date' => '2029-03-03 10:00:00']),
            $certificate->id
        );

        $this->assertSame('2029-03-03 10:00:00', $updated->due_date->format('Y-m-d H:i:s'));
        $this->assertDatabaseHas('certificates', ['id' => $certificate->id, 'due_date' => '2029-03-03 10:00:00']);
    }

    #[Test]
    public function it_throws_conflict_when_updating_a_legacy_certificate()
    {
        $certificate = Certificate::factory()->legacy()->create();

        $this->expectException(ConflictHttpException::class);
        $this->expectExceptionMessage("Certificate {$certificate->id} is already deleted.");

        $this->makeService()->update(CertificateServiceDTO::fromArray(['due_date' => '2029-03-03 10:00:00']), $certificate->id);
    }

    #[Test]
    public function it_does_not_touch_a_legacy_certificate_when_the_update_conflicts()
    {
        $certificate = Certificate::factory()->legacy()->create(['due_date' => '2026-01-01 00:00:00']);

        try {
            $this->makeService()->update(CertificateServiceDTO::fromArray(['due_date' => '2029-03-03 10:00:00']), $certificate->id);
        } catch (ConflictHttpException) {
        }

        $this->assertDatabaseHas('certificates', ['id' => $certificate->id, 'due_date' => '2026-01-01 00:00:00']);
    }

    #[Test]
    public function it_rejects_changing_identity_fields_on_update()
    {
        $certificate = Certificate::factory()->create();

        $this->expectException(ValidationException::class);

        $this->makeService()->update(
            CertificateServiceDTO::fromArray(['user_id' => User::factory()->create()->id]),
            $certificate->id
        );
    }

    #[Test]
    public function it_rejects_updating_an_unknown_certificate()
    {
        $this->expectException(ValidationException::class);

        $this->makeService()->update(CertificateServiceDTO::fromArray(['due_date' => '2029-03-03 10:00:00']), 999999);
    }

    // ------------------------------------------------------------------
    // delete
    // ------------------------------------------------------------------

    #[Test]
    public function it_soft_deletes_an_active_certificate()
    {
        $certificate = Certificate::factory()->create();

        $this->makeService()->delete($certificate->id);

        $this->assertSoftDeleted('certificates', ['id' => $certificate->id]);
    }

    #[Test]
    public function it_throws_conflict_when_deleting_a_certificate_that_is_already_legacy()
    {
        $certificate = Certificate::factory()->legacy()->create();
        $deletedAt = $certificate->deleted_at;

        try {
            $this->makeService()->delete($certificate->id);
            $this->fail('Esperado ConflictHttpException');
        } catch (ConflictHttpException $e) {
            $this->assertSame("Certificate {$certificate->id} is already deleted.", $e->getMessage());
        }

        $this->assertEquals($deletedAt, Certificate::withTrashed()->find($certificate->id)->deleted_at);
    }

    #[Test]
    public function it_throws_model_not_found_when_deleting_an_unknown_certificate()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->makeService()->delete(999999);
    }
}
