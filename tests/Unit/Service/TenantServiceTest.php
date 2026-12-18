<?php

namespace Service;

use App\DTO\Repository\TenantRepositoryDTO;
use App\DTO\Service\TenantServiceDTO;
use App\Jobs\AzureBlobDeleteJob;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Contracts\TenantRepositoryInterface;
use App\Services\Implementation\TenantService;
use App\Validators\TenantValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Queue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TenantServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_tenant_list_and_default_paginate_qtd()
    {
        $tenant = Tenant::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($tenant->take(10), 10,10,1);

        $dto = TenantServiceDTO::fromArray([]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenants')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($tenant[$key]->id, $data->id);
            $this->assertEquals($tenant[$key]->name, $data->name);
            $this->assertEquals($tenant[$key]->logo, $data->logo);
            $this->assertEquals($tenant[$key]->icon, $data->icon);
            $this->assertEquals($tenant[$key]->dominant_color, $data->dominant_color);
            $this->assertEquals($tenant[$key]->secondary_color, $data->secondary_color);
            $this->assertEquals($tenant[$key]->created_at, $data->created_at);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $tenant = Tenant::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($tenant->take(8), 10,8,1);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenants')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $dto = TenantServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_tenants_list()
    {
        $tenantFiltered = Tenant::factory()->create(['name' => 'Alpha Tenant']);
        Tenant::factory()->create(['name' => 'Beta Tenant']);
        $paginated = new LengthAwarePaginator(collect([$tenantFiltered]), 10,8,1);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenants')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $dto = TenantServiceDTO::fromArray([
            'name' => $tenantFiltered->name
        ]);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($tenantFiltered->name, $result->items()[0]->name);
    }

    #[Test]
    public function it_returns_correct_data_types_for_tenant_find_by_id()
    {
        $tenant = Tenant::factory()->create();

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantById')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $data = $service->show($tenant->id);

        $this->assertEquals($tenant->id, $data->id);
        $this->assertEquals($tenant->name, $data->name);
        $this->assertEquals($tenant->logo, $data->logo);
        $this->assertEquals($tenant->icon, $data->icon);
        $this->assertEquals($tenant->dominant_color, $data->dominant_color);
        $this->assertEquals($tenant->secondary_color, $data->secondary_color);
        $this->assertEquals($tenant->created_at, $data->created_at);
    }

    #[Test]
    public function it_returns_for_non_existent_tenant_find_by_id()
    {
        $randomId = random_int(2,10);
        Tenant::factory()->create(['id' => 1]);
        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $this->expectException(ModelNotFoundException::class);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_tenant_and_returns_correct_structure()
    {
        $tenant = Tenant::factory()->create();

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('create')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $dto = TenantServiceDTO::fromArray([
            'name' => 'Alpha Tenant',
            'domain' => 'alpha-tenant.com',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);
        $data = $service->create($dto);

        $this->assertEquals($tenant->id, $data->id);
        $this->assertEquals($tenant->name, $data->name);
        $this->assertEquals($tenant->logo, $data->logo);
        $this->assertEquals($tenant->icon, $data->icon);
        $this->assertEquals($tenant->dominant_color, $data->dominant_color);
        $this->assertEquals($tenant->secondary_color, $data->secondary_color);
        $this->assertEquals($tenant->created_at, $data->created_at);
    }

    #[Test]
    public function it_validates_name_already_exists_create()
    {
        $tenantName = 'Existent Tenant';
        Tenant::factory()->create(['name' => $tenantName]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldNotReceive('create');

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $dto = TenantServiceDTO::fromArray([
            'name' => $tenantName,
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_invalid_color_format_create()
    {
        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldNotReceive('create');

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $dto = TenantServiceDTO::fromArray([
            'name' => 'Test Tenant',
            'dominant_color' => 'invalid-color',
            'secondary_color' => '#3498DB',
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_invalid_secondary_color_format_create()
    {
        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldNotReceive('create');

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $dto = TenantServiceDTO::fromArray([
            'name' => 'Test Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => 'not-a-color',
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_tenant_and_returns_correct_structure()
    {
        $tenant = Tenant::factory()->create();
        $tenant->name = 'Updated Tenant';
        $tenant->logo = 'logo_1.png';
        $tenant->icon = 'icon_1.png';
        $tenant->dominant_color = '#FF5733';
        $tenant->secondary_color = '#3498DB';

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantById')
            ->once()
            ->andReturn($tenant);
        $tenantRepository->shouldReceive('update')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $dto = TenantServiceDTO::fromArray([
            'name' => 'Updated Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);
        $data = $service->update($dto, $tenant->id);

        $this->assertEquals($tenant->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
        $this->assertEquals($dto->dominant_color, $data->dominant_color);
        $this->assertEquals($dto->secondary_color, $data->secondary_color);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $tenant = Tenant::factory()->create();
        $tenant->name = 'Updated Tenant';
        $tenant->dominant_color = '#FF5733';
        $tenant->secondary_color = '#3498DB';

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantById')
            ->once()
            ->andReturn($tenant);
        $tenantRepository->shouldReceive('update')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $dto = TenantServiceDTO::fromArray([
            'name' => 'Updated Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);
        $data = $service->update($dto, $tenant->id);

        $this->assertEquals($tenant->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
    }

    #[Test]
    public function it_validates_name_already_exists_update()
    {
        $tenantName = 'Existent Tenant';
        Tenant::factory()->create(['name' => $tenantName]);
        $tenant = Tenant::factory()->create(['name' => 'New Tenant']);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldNotReceive('update');

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $dto = TenantServiceDTO::fromArray([
            'name' => $tenantName,
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $tenant->id);
    }

    #[Test]
    public function it_deletes_tenant()
    {
        Queue::fake();

        $tenant = Tenant::factory()->create();

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('delete')
            ->once()
            ->andReturnNull();
        $tenantRepository->shouldReceive('getTenantById')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());

        $service->delete($tenant->id);
    }

    #[Test]
    public function it_does_not_dispatch_azure_blob_delete_jobs_for_logo_and_icon_on_delete()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $tenant = Tenant::factory()->create([
            'logo' => '/blobServices/default/containers/container/blobs/tenants/1/logo_2026-01-01.png',
            'icon' => '/blobServices/default/containers/container/blobs/tenants/1/icon_2026-01-01.png',
        ]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('delete')->once()->andReturnNull();
        $tenantRepository->shouldReceive('getTenantById')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $service->delete($tenant->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function it_deletes_default_tenant()
    {
        $tenant = Tenant::factory()->create(['is_default' => true]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldNotReceive('delete');

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Tenant default cannot be deleted.');
        $service->delete($tenant->id);
    }

    #[Test]
    public function it_returns_default_tenant()
    {
        $tenant = Tenant::factory()->create(['id' => 1]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getDefaultTenant')
            ->once()
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());

        $result = $service->getDefault();

        $this->assertEquals($tenant->id, $result->id);
        $this->assertEquals($tenant->name, $result->name);
    }

    #[Test]
    public function it_returns_tenant_by_user_id()
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $user = User::factory()->create(['customer_id' => $customer->id]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantByUserId')
            ->once()
            ->with(Mockery::on(function ($dto) use ($user) {
                return $dto instanceof TenantRepositoryDTO
                    && $dto->user_id === $user->id;
            }))
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());

        $result = $service->getTenantByUserId($user->id);

        $this->assertEquals($tenant->id, $result->id);
        $this->assertEquals($tenant->name, $result->name);
    }

    #[Test]
    public function it_falls_back_to_default_tenant_when_user_has_no_tenant()
    {
        $user = User::factory()->create(['tenant_id' => null]);
        $defaultTenant = Tenant::factory()->create(['is_default' => true]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantByUserId')
            ->once()
            ->with(Mockery::on(function ($dto) use ($user) {
                return $dto instanceof TenantRepositoryDTO
                    && $dto->user_id === $user->id;
            }))
            ->andReturnNull();
        $tenantRepository->shouldReceive('getDefaultTenant')
            ->once()
            ->andReturn($defaultTenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $result = $service->getTenantByUserId($user->id);

        $this->assertEquals($defaultTenant->id, $result->id);
        $this->assertTrue((bool) $result->is_default);
    }

    #[Test]
    public function it_does_not_fall_back_to_default_tenant_when_user_has_a_tenant()
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantByUserId')
            ->once()
            ->andReturn($tenant);
        $tenantRepository->shouldNotReceive('getDefaultTenant');

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $result = $service->getTenantByUserId($user->id);

        $this->assertEquals($tenant->id, $result->id);
    }

    #[Test]
    public function it_validates_non_existent_user_id()
    {
        $nonExistentUserId = 99999;

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldNotReceive('getTenantByUserId');

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());

        $this->expectException(ValidationException::class);
        $service->getTenantByUserId($nonExistentUserId);
    }

    #[Test]
    public function it_changes_default_tenant()
    {
        $tenant = Tenant::factory()->create();

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantById')
            ->once()
            ->with($tenant->id)
            ->andReturn($tenant);
        $tenantRepository->shouldReceive('changeDefaultTenant')
            ->once()
            ->with($tenant)
            ->andReturn($tenant);

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());
        $result = $service->changeDefaultTenant($tenant->id);

        $this->assertInstanceOf(Tenant::class, $result);
        $this->assertEquals($tenant->id, $result->id);
    }

    #[Test]
    public function it_throws_validation_exception_when_tenant_not_found_on_change_default()
    {
        $randomId = random_int(10000, 99999);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());
        $tenantRepository->shouldNotReceive('changeDefaultTenant');

        $this->app->instance(TenantRepositoryInterface::class, $tenantRepository);

        $service = new TenantService($tenantRepository, new TenantValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->changeDefaultTenant($randomId);
    }

    #[Test]
    public function it_does_not_dispatch_an_azure_blob_delete_job_for_the_tenant_video_intro_on_delete()
    {
        Queue::fake();

        $tenant = Tenant::factory()->create([
            'logo' => null,
            'icon' => null,
            'video_path' => '/blobServices/default/containers/container/blobs/tenants/1/video_intro_2026-01-01.mp4',
        ]);

        $tenantRepository = Mockery::mock(TenantRepositoryInterface::class);
        $tenantRepository->shouldReceive('getTenantById')->once()->andReturn($tenant);
        $tenantRepository->shouldReceive('delete')->once()->andReturnNull();

        (new TenantService($tenantRepository, new TenantValidator()))->delete($tenant->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }
}
