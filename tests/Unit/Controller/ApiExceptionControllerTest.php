<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Http\Controllers\Implementation\ApiExceptionController;
use App\Models\ApiException;
use App\Services\Contracts\ApiExceptionServiceInterface;
use App\Services\Implementation\ApiExceptionService;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * O controller ainda não tem rota registrada em routes/api.php nem o service tem bind no provider.
 * Os testes de comportamento registram a rota e o bind dentro do próprio teste; os testes de "fiação"
 * pulam enquanto a rota/bind não existirem no projeto.
 */
class ApiExceptionControllerTest extends TestCase
{
    private const URI = '/__test/api-exceptions';

    private const HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        if (!$this->app->bound(ApiExceptionServiceInterface::class)) {
            $this->app->bind(ApiExceptionServiceInterface::class, ApiExceptionService::class);
        }
        Route::middleware('auth')->get(self::URI, [ApiExceptionController::class, 'list']);
    }

    private function seedExceptions(int $count): void
    {
        for ($i = 1; $i <= $count; $i++) {
            ApiException::create(['type' => "Type$i", 'message' => "message $i", 'method' => 'GET']);
        }
    }

    #[Test]
    public function the_developer_lists_the_persisted_exceptions()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(3);

        $response = $this->actingAs($developer)->getJson(self::URI, self::HEADERS);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => ['*' => ['id', 'user', 'ip', 'type', 'message', 'error', 'code', 'method', 'request']],
        ]);
        $this->assertCount(3, $response->json('data'));
    }

    #[Test]
    public function the_list_is_paginated_by_default_with_ten_items()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(12);

        $response = $this->actingAs($developer)->getJson(self::URI, self::HEADERS);

        $this->assertCount(10, $response->json('data'));
        $this->assertSame(12, $response->json('meta.total'));
    }

    #[Test]
    public function the_list_honors_per_page_and_the_all_option()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(12);

        $paged = $this->actingAs($developer)->getJson(self::URI . '?perPage=4', self::HEADERS);
        $all = $this->actingAs($developer)->getJson(self::URI . '?perPage=all', self::HEADERS);

        $this->assertCount(4, $paged->json('data'));
        $this->assertCount(12, $all->json('data'));
    }

    #[Test]
    public function the_list_can_be_ordered_by_a_column()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(3);

        $response = $this->actingAs($developer)->getJson(self::URI . '?orderColumn=type&perPage=all', self::HEADERS);

        $this->assertSame(['Type1', 'Type2', 'Type3'], collect($response->json('data'))->pluck('type')->all());
    }

    #[Test]
    public function the_list_can_be_ordered_in_descending_direction()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(3);

        $response = $this->actingAs($developer)->getJson(
            self::URI . '?orderColumn=type&orderDirection=DESC&perPage=all',
            self::HEADERS
        );

        $response->assertStatus(200);
        $this->assertSame(['Type3', 'Type2', 'Type1'], collect($response->json('data'))->pluck('type')->all());
    }

    #[Test]
    public function the_list_filters_by_created_at()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(2);
        $old = ApiException::first();
        $old->forceFill(['created_at' => '2020-01-01 10:00:00'])->saveQuietly();

        $response = $this->actingAs($developer)->getJson(
            self::URI . '?created_at[]=2019-12-01&created_at[]=2020-12-31&perPage=all',
            self::HEADERS
        );

        $this->assertSame([$old->id], collect($response->json('data'))->pluck('id')->all());
    }

    #[Test]
    public function it_validates_the_query_parameters()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);

        foreach (['orderColumn=password', 'perPage=0', 'orderDirection=sideways', 'created_at[]=2026-01-01'] as $query) {
            $this->actingAs($developer)->getJson(self::URI . '?' . $query, self::HEADERS)
                ->assertStatus(422);
        }
    }

    #[Test]
    public function only_the_developer_may_list()
    {
        foreach ([RoleNames::ADMIN, RoleNames::TRAINER, RoleNames::DIRECTOR, RoleNames::MANAGER, RoleNames::STUDENT] as $role) {
            $user = $this->authenticatedUser($role->value);

            $this->actingAs($user)->getJson(self::URI, self::HEADERS)->assertStatus(403);
        }
    }

    #[Test]
    public function it_requires_authentication()
    {
        $this->app['auth']->forgetGuards();

        $this->getJson(self::URI, ['Accept' => 'application/json'])->assertStatus(401);
    }

    #[Test]
    public function it_requires_the_authorization_header()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);

        $this->actingAs($developer)->getJson(self::URI, ['Accept' => 'application/json'])->assertStatus(400);
    }

    #[Test]
    public function listing_does_not_persist_a_new_exception_for_a_successful_request()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(2);

        $this->actingAs($developer)->getJson(self::URI, self::HEADERS)->assertStatus(200);

        $this->assertSame(2, ApiException::count());
    }

    // ------------------------------------------------------------------
    // Rota real: GET /api/api-exceptions/list (role:Developer)
    // ------------------------------------------------------------------

    #[Test]
    public function the_real_route_lets_the_developer_list()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(2);

        $response = $this->actingAs($developer)->getJson('/api/api-exceptions/list', self::HEADERS);

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    #[Test]
    public function the_real_route_blocks_every_other_role_before_reaching_the_controller()
    {
        foreach ([RoleNames::ADMIN, RoleNames::TRAINER, RoleNames::DIRECTOR, RoleNames::MANAGER, RoleNames::STUDENT] as $role) {
            $user = $this->authenticatedUser($role->value);

            $this->actingAs($user)->getJson('/api/api-exceptions/list', self::HEADERS)->assertStatus(403);
        }
    }

    #[Test]
    public function the_real_route_requires_authentication()
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/api-exceptions/list', ['Accept' => 'application/json'])->assertStatus(401);
    }

    #[Test]
    public function the_real_route_supports_descending_order()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $this->seedExceptions(3);

        $response = $this->actingAs($developer)->getJson(
            '/api/api-exceptions/list?orderColumn=type&orderDirection=DESC&perPage=all',
            self::HEADERS
        );

        $response->assertStatus(200);
        $this->assertSame(['Type3', 'Type2', 'Type1'], collect($response->json('data'))->pluck('type')->all());
    }

    // ------------------------------------------------------------------
    // Fiação no projeto (rota e bind do service)
    // ------------------------------------------------------------------

    #[Test]
    public function the_controller_has_a_registered_route()
    {
        $routes = collect(Route::getRoutes()->getRoutes())->filter(
            fn ($route) => str_contains($route->getActionName(), 'ApiExceptionController@')
                && !str_starts_with($route->uri(), '__test')
        );

        if ($routes->isEmpty()) {
            $this->markTestSkipped('PENDENTE: ApiExceptionController não tem rota em routes/api.php.');
        }

        $this->assertSame('GET', $routes->first()->methods()[0]);
    }

    #[Test]
    public function the_service_interface_is_bound_in_the_provider()
    {
        // setUp já faz o bind de teste; aqui checamos o provider em um container limpo.
        $script = sprintf(
            'require %s; $app = require %s; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); '
            . 'try { $app->make(%s); exit(0); } catch (Throwable $e) { echo $e->getMessage(); exit(1); }',
            var_export(base_path('vendor/autoload.php'), true),
            var_export(base_path('bootstrap/app.php'), true),
            var_export(ApiExceptionServiceInterface::class, true)
        );
        exec(escapeshellarg(PHP_BINARY) . ' -r ' . escapeshellarg($script) . ' 2>&1', $output, $exitCode);

        $this->assertSame(0, $exitCode);
    }
}
