<?php

namespace Controller;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as RouteFacade;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Mantém a documentação OpenAPI do CertificateController coerente com as rotas registradas.
 */
class CertificateOpenApiTest extends TestCase
{
    private string $source;

    protected function setUp(): void
    {
        parent::setUp();
        $this->source = file_get_contents(app_path('Http/Controllers/Implementation/CertificateController.php'));
    }

    /**
     * @return array<int, Route>
     */
    private function certificateRoutes(): array
    {
        return array_values(array_filter(
            iterator_to_array(RouteFacade::getRoutes()),
            fn (Route $route) => str_contains($route->getActionName(), 'CertificateController@')
        ));
    }

    #[Test]
    public function every_certificate_route_is_documented_with_its_http_method_and_path()
    {
        $routes = $this->certificateRoutes();
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            $method = ucfirst(strtolower($route->methods()[0]));
            $path = '/' . $route->uri();

            $this->assertMatchesRegularExpression(
                '/@OA\\\\' . $method . '\(\s*\*?\s*path="' . preg_quote($path, '/') . '"/s',
                $this->source,
                "{$route->methods()[0]} $path não está documentado no CertificateController"
            );
        }
    }

    #[Test]
    public function there_is_no_documentation_for_the_removed_create_endpoint()
    {
        $this->assertStringNotContainsString('/api/certificate/create', $this->source);

        // o unico POST documentado e o do restore
        preg_match_all('/@OA\\\\Post\(\s*\*\s*path="([^"]+)"/', $this->source, $matches);
        $this->assertSame(['/api/certificate/{id}/restore'], $matches[1]);
    }

    #[Test]
    public function the_authenticated_pdf_endpoint_is_documented_with_the_id_path_parameter()
    {
        $this->assertStringContainsString('path="/api/certificate/get-certificate/{id}"', $this->source);
        $this->assertStringNotContainsString('name="student_id"', $this->source);
    }

    #[Test]
    public function the_update_documentation_only_exposes_the_due_date()
    {
        preg_match('/@OA\\\\Patch\((.*?)\n     \* \)/s', $this->source, $matches);

        $this->assertNotEmpty($matches, 'Anotação PATCH não encontrada');
        $this->assertStringContainsString('property="due_date"', $matches[1]);
        $this->assertStringNotContainsString('property="user_id"', $matches[1]);
        $this->assertStringNotContainsString('property="course_id"', $matches[1]);
    }

    #[Test]
    public function the_generated_swagger_file_is_valid_json_when_it_exists()
    {
        $file = storage_path('api-docs/api-docs.json');
        if (!file_exists($file)) {
            $this->markTestSkipped('api-docs.json ainda não foi gerado (php artisan l5-swagger:generate).');
        }

        $this->assertNotNull(json_decode(file_get_contents($file), true), 'api-docs.json inválido');
    }
}
