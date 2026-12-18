<?php

namespace Tests\Unit\Provider;

use App\Actions\Contracts\CreateCertificateActionInterface;
use App\Actions\Contracts\ExpireCertificatesActionInterface;
use App\Actions\Contracts\ResolveCourseSupervisorActionInterface;
use App\Actions\Implementation\CreateCertificateAction;
use App\Actions\Implementation\ExpireCertificatesAction;
use App\Actions\Implementation\ResolveCourseSupervisorAction;
use App\Repositories\Contracts\CertificateRepositoryInterface;
use App\Repositories\Implementation\CertificateRepository;
use App\Services\Contracts\CertificateServiceInterface;
use App\Services\Implementation\CertificateService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateBindingsTest extends TestCase
{
    public static function bindings(): array
    {
        return [
            'certificate repository' => [CertificateRepositoryInterface::class, CertificateRepository::class],
            'certificate service' => [CertificateServiceInterface::class, CertificateService::class],
            'create certificate action' => [CreateCertificateActionInterface::class, CreateCertificateAction::class],
            'expire certificates action' => [ExpireCertificatesActionInterface::class, ExpireCertificatesAction::class],
            'resolve course supervisor action' => [ResolveCourseSupervisorActionInterface::class, ResolveCourseSupervisorAction::class],
        ];
    }

    #[Test]
    #[DataProvider('bindings')]
    public function the_container_resolves_the_interface_to_its_implementation(string $abstract, string $concrete)
    {
        $this->assertInstanceOf($concrete, $this->app->make($abstract));
    }

    #[Test]
    public function the_service_is_built_with_its_real_dependencies()
    {
        $service = $this->app->make(CertificateServiceInterface::class);

        $this->assertInstanceOf(CertificateService::class, $service);
    }

    #[Test]
    #[DataProvider('courseRequests')]
    public function the_course_requests_can_be_loaded_without_a_php_fatal_error(string $class)
    {
        // Um erro fatal ao carregar a classe derrubaria a suíte inteira, então a checagem roda em um processo à parte.
        $script = sprintf('require %s; class_exists(%s);', var_export(base_path('vendor/autoload.php'), true), var_export($class, true));
        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script) . ' 2>&1', $output, $exitCode);

        $this->assertSame(0, $exitCode, "$class não carrega: " . trim(implode(' ', $output)));
    }

    public static function courseRequests(): array
    {
        return [
            'create' => [\App\Http\Requests\Course\CourseCreateRequest::class],
            'list' => [\App\Http\Requests\Course\CourseListRequest::class],
            'update' => [\App\Http\Requests\Course\CourseUpdateRequest::class],
        ];
    }
}
