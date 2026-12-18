<?php

namespace Controller;

use App\Models\Certificate;
use App\Services\Contracts\CertificateServiceInterface;
use Illuminate\Http\Response;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificatePublicControllerTest extends TestCase
{
    private function makePdfResponse(): Response
    {
        return new Response('%PDF-1.4 mock', 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="certificate.pdf"',
        ]);
    }

    #[Test]
    public function it_generates_the_public_certificate_and_returns_a_pdf_response()
    {
        $certificate = Certificate::factory()->create();

        $response = $this->get(
            "/api/certificate-by-hash/{$certificate->certificate_hash}",
            ['Accept' => 'application/json']
        );

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    #[Test]
    public function it_does_not_require_authentication()
    {
        $this->app['auth']->forgetGuards();
        $certificate = Certificate::factory()->create();

        $this->get("/api/certificate-by-hash/{$certificate->certificate_hash}", ['Accept' => 'application/json'])
            ->assertStatus(200);
    }

    #[Test]
    public function it_still_serves_the_pdf_of_a_legacy_certificate()
    {
        $certificate = Certificate::factory()->legacy()->create();

        $response = $this->get(
            "/api/certificate-by-hash/{$certificate->certificate_hash}",
            ['Accept' => 'application/json']
        );

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    #[Test]
    public function it_delegates_the_hash_to_the_service()
    {
        $certificate = Certificate::factory()->create();

        $service = Mockery::mock(CertificateServiceInterface::class);
        $service->shouldReceive('generatePublicCertificate')
            ->once()
            ->withArgs(fn ($dto) => $dto->certificate_hash === $certificate->certificate_hash)
            ->andReturn($this->makePdfResponse());
        $this->app->instance(CertificateServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        $response = $this->getJson(
            "/api/certificate-by-hash/{$certificate->certificate_hash}",
            ['Accept' => 'application/json']
        );

        $response->assertSuccessful();
        $response->assertHeader('Content-Type', 'application/pdf');
    }

    #[Test]
    public function it_validates_that_the_hash_must_exist()
    {
        $service = Mockery::mock(CertificateServiceInterface::class);
        $service->shouldNotReceive('generatePublicCertificate');
        $this->app->instance(CertificateServiceInterface::class, $service);

        $response = $this->getJson('/api/certificate-by-hash/does-not-exist', ['Accept' => 'application/json']);

        $response->assertStatus(422);
        $this->assertSame($this->invalidFieldMessage('certificate_hash'), $response->json('data.message'));
    }

    #[Test]
    public function it_no_longer_resolves_the_hash_from_user_has_courses()
    {
        $certificate = Certificate::factory()->create();

        // O hash antigo vivia em user_has_courses; agora só a tabela certificates é fonte da verdade.
        $this->assertDatabaseMissing('user_has_courses', ['user_id' => $certificate->user_id]);
        $this->get("/api/certificate-by-hash/{$certificate->certificate_hash}", ['Accept' => 'application/json'])
            ->assertStatus(200);
    }

    #[Test]
    public function it_requires_the_accept_header()
    {
        $certificate = Certificate::factory()->create();

        $this->get("/api/certificate-by-hash/{$certificate->certificate_hash}", ['Accept' => ''])
            ->assertStatus(400);
    }
}
