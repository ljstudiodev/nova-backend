<?php

namespace Controller;

use App\Http\Resources\TenantResource;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Contracts\TenantServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class TenantControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_tenant_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->count(15)->create();

        $paginated = new LengthAwarePaginator($tenant->take(10), 10,10,1);

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->getJson('/api/tenants/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'logo_path',
                    'icon_path',
                    'theme' => [
                        'primary',
                        'secondary',
                    ],
                    'dominant_color',
                    'secondary_color',
                    'created_at',
                    'updated_at'
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $tenant) {
            $this->assertIsInt($tenant['id']);
            $this->assertIsString($tenant['name']);
            $this->assertIsString($tenant['created_at']);
            $this->assertIsArray($tenant['theme']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($tenant->take(8), 10,8,1);

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->getJson('/api/tenants/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_tenants_list()
    {
        $user = $this->authenticatedUser();
        $tenantFiltered = Tenant::factory()->create(['name' => 'Alpha Tenant']);
        Tenant::factory()->create(['name' => 'Beta Tenant']);

        $paginated = new LengthAwarePaginator([$tenantFiltered], 10,8,1);

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->getJson('/api/tenants/list?name=Alpha&perPage=10', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($tenantFiltered->name, $json[0]['name']);
    }

    #[Test]
    public function it_returns_correct_data_types_for_tenant_find_by_id()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('show')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->getJson("/api/tenants/{$tenant->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['created_at']);
        $this->assertIsArray($json['theme']);
        $this->assertArrayHasKey('primary', $json['theme']);
        $this->assertArrayHasKey('secondary', $json['theme']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_tenant_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/tenants/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_tenant_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->make([
            'name' => 'New Tenant',
            'logo' => '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/tenants/1/logo_2026-01-01-10-00-00.png',
            'icon' => '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/tenants/1/icon_2026-01-01-10-00-00.png',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
            'id' => 1,
            'created_at' => \Carbon\Carbon::now()->toDateTimeString(),
        ]);

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('create')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $logo = UploadedFile::fake()->image('logo.png', 100, 100);
        $icon = UploadedFile::fake()->image('icon.png', 50, 50);

        $response = $this->actingAs($user)->post('/api/tenants/create', [
            'name' => 'New Tenant',
            'domain' => 'new-tenant.com',
            'logo' => $logo,
            'icon' => $icon,
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'domain',
                'logo_path',
                'icon_path',
                'theme' => [
                    'primary',
                    'secondary',
                ],
                'dominant_color',
                'secondary_color',
                'created_at',
                'updated_at'
            ]
        ]);
        $response->assertJsonFragment(['name' => 'New Tenant']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['created_at']);
        $this->assertIsArray($json['theme']);
    }

    #[Test]
    public function it_validates_required_fields_create()
    {
        $user = $this->authenticatedUser();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('create');

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->post('/api/tenants/create', [
            'name' => 'Test Tenant',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_dominant_color_format_create()
    {
        $user = $this->authenticatedUser();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('create');

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->post('/api/tenants/create', [
            'name' => 'Test Tenant',
            'dominant_color' => 'invalid-color',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_secondary_color_format_create()
    {
        $user = $this->authenticatedUser();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('create');

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->post('/api/tenants/create', [
            'name' => 'Test Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => 'invalid-color',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_name_already_exists_create()
    {
        $user = $this->authenticatedUser();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('create');
        Tenant::factory()->create(['name' => 'New Tenant']);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->postJson('/api/tenants/create', [
            'name' => 'New Tenant',
            'domain' => 'new-tenant.com',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('name'), $json['message']);
    }

    #[Test]
    public function it_validates_domain_is_required_create()
    {
        $user = $this->authenticatedUser();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('create');

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->postJson('/api/tenants/create', [
            'name' => 'Test Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingRequiredField('domain'), $json['message']);
    }

    #[Test]
    public function it_validates_domain_dns_create()
    {
        $user = $this->authenticatedUser();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('create');

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->postJson('/api/tenants/create', [
            'name' => 'Test Tenant',
            'domain' => 'not-a-real-domain.invalid',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertStringContainsString('valid DNS', $json['message']);
    }

    #[Test]
    public function it_updates_tenant_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create([
            'name' => 'Tenant Old',
            'id' => 1,
            'created_at' => \Carbon\Carbon::now()->toDateTimeString(),
        ]);
        $tenant->name = 'Tenant Update';
        $tenant->dominant_color = '#FF5733';
        $tenant->secondary_color = '#3498DB';

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('update')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->patchJson("/api/tenants/{$tenant->id}", [
            'name' => 'Tenant Update',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'logo_path',
                'icon_path',
                'theme' => [
                    'primary',
                    'secondary',
                ],
                'dominant_color',
                'secondary_color',
                'created_at',
                'updated_at'
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Tenant Update', $json['name']);
        $this->assertIsString($json['created_at']);
        $this->assertIsArray($json['theme']);
    }

    #[Test]
    public function it_accepts_a_partial_payload_on_update()
    {
        // PATCH nao tem campos obrigatorios: so o que foi enviado e validado
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('update')->once()->andReturn($tenant);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->patchJson("/api/tenants/{$tenant->id}", [
            'name' => 'Updated Name',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_validates_name_already_exists_update()
    {
        $user = $this->authenticatedUser();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('update');
        Tenant::factory()->create(['name' => 'Existent Tenant']);
        $tenant = Tenant::factory()->create(['name' => 'New Tenant']);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->patchJson("/api/tenants/{$tenant->id}", [
            'name' => 'Existent Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('name'), $json['message']);
    }

    #[Test]
    public function it_validates_domain_dns_update()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('update');

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->patchJson("/api/tenants/{$tenant->id}", [
            'name' => 'Tenant Update',
            'domain' => 'not-a-real-domain.invalid',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertStringContainsString('valid DNS', $json['message']);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $user = $this->authenticatedUser();

        $tenant = Tenant::factory()->create(['name' => 'New Tenant']);

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('update')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/tenants/{$tenant->id}", [
            'name' => 'New Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => 'New Tenant']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('New Tenant', $json['name']);
    }

    #[Test]
    public function it_deletes_tenant_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('delete')->once();

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->deleteJson("/api/tenants/{$tenant->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_returns_default_tenant()
    {
        $tenant = Tenant::factory()->create();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('getDefault')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->getJson('/api/tenant/default', [
            'Accept' => 'application/json',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'logo_path',
                'icon_path',
                'theme' => [
                    'primary',
                    'secondary',
                ],
                'dominant_color',
                'secondary_color',
                'created_at',
                'updated_at'
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
    }

    #[Test]
    public function it_returns_tenant_by_user_id()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('getTenantByUserId')
            ->once()
            ->with($user->id)
            ->andReturn($tenant);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->getJson("/api/tenants/user/{$user->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'logo_path',
                'icon_path',
                'theme' => [
                    'primary',
                    'secondary',
                ],
                'dominant_color',
                'secondary_color',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals($tenant->name, $json['name']);
    }

    #[Test]
    public function it_returns_404_when_tenant_not_found_by_user_id()
    {
        $user = $this->authenticatedUser();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('getTenantByUserId')
            ->once()
            ->andThrow(new NotFoundHttpException());

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->getJson("/api/tenants/user/{$user->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_changes_default_tenant_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldReceive('changeDefaultTenant')
            ->once()
            ->with($tenant->id)
            ->andReturn($tenant);

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->postJson("/api/tenants/change-default-tenant/{$tenant->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'logo_path',
                'icon_path',
                'theme' => [
                    'primary',
                    'secondary',
                ],
                'dominant_color',
                'secondary_color',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals($tenant->name, $json['name']);
    }

    #[Test]
    public function it_returns_404_when_tenant_not_found_on_change_default()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $tenantService = Mockery::mock(TenantServiceInterface::class);
        $tenantService->shouldNotReceive('changeDefaultTenant');

        $this->app->instance(TenantServiceInterface::class, $tenantService);

        $response = $this->actingAs($user)->postJson("/api/tenants/change-default-tenant/$randomId", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/tenants/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/tenants/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->post('/api/tenants/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/tenants/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }


}
