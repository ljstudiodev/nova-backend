<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\TenantRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Implementation\TenantRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TenantRepositoryTest extends TestCase
{
    private TenantRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(TenantRepository::class);
    }

    #[Test]
    public function it_creates_tenant()
    {
        $dto = TenantRepositoryDTO::fromArray([
            'name' => 'Test Tenant',
            'domain' => 'test-tenant.example.com',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $tenant = $this->repository->create($dto);

        $this->assertInstanceOf(Tenant::class, $tenant);
        $this->assertEquals($dto->name, $tenant->name);
        $this->assertEquals($dto->dominant_color, $tenant->dominant_color);
        $this->assertEquals($dto->secondary_color, $tenant->secondary_color);
        $this->assertDatabaseHas('tenants', ['name' => $dto->name]);
    }

    #[Test]
    public function it_gets_tenants_by_name()
    {
        Tenant::factory()->create(['name' => 'Alpha Tenant']);
        Tenant::factory()->create(['name' => 'Beta Tenant']);
        Tenant::factory()->create(['name' => 'Gamma Tenant']);

        $dto = TenantRepositoryDTO::fromArray([
            'name' => 'Alpha Tenant',
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(1, $tenants->total());
        $this->assertCount(1, $tenants->items());
        $this->assertEquals('Alpha Tenant', $tenants->first()->name);
    }

    #[Test]
    public function it_gets_tenants_by_domain()
    {
        Tenant::factory()->create(['domain' => 'alpha@domain.com']);
        Tenant::factory()->create(['domain' => 'beta@domain.com']);
        Tenant::factory()->create(['domain' => 'gamma@domain.com']);

        $dto = TenantRepositoryDTO::fromArray([
            'domain' => 'alpha@domain.com',
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(1, $tenants->total());
        $this->assertCount(1, $tenants->items());
        $this->assertEquals('alpha@domain.com', $tenants->first()->domain);
    }


    #[Test]
    public function it_gets_tenants_by_created_at()
    {
        Tenant::factory()->create(['created_at' => '2026-01-01']);
        $tenant1 = Tenant::factory()->create(['created_at' => '2026-01-03']);
        $tenant2 = Tenant::factory()->create(['created_at' => '2026-01-05']);

        $dto = TenantRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(2, $tenants->total());
        $this->assertCount(2, $tenants->items());
        $this->assertEquals($tenant1->name, $tenants->first()->name);
        $this->assertEquals($tenant2->name, $tenants->last()->name);
    }

    #[Test]
    public function it_gets_tenants_by_updated_at()
    {
        Tenant::factory()->create(['updated_at' => '2026-01-01']);
        $tenant1 = Tenant::factory()->create(['updated_at' => '2026-01-03']);
        $tenant2 = Tenant::factory()->create(['updated_at' => '2026-01-05']);

        $dto = TenantRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(2, $tenants->total());
        $this->assertCount(2, $tenants->items());
        $this->assertEquals($tenant1->name, $tenants->first()->name);
        $this->assertEquals($tenant2->name, $tenants->last()->name);
    }

    #[Test]
    public function it_gets_all_tenants_when_no_filter_with_paginate_set()
    {
        Tenant::factory()->count(10)->create();

        $dto = TenantRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(10, $tenants->total());
        $this->assertCount(5, $tenants->items());
    }

    #[Test]
    public function it_gets_all_tenants_when_no_filter_with_no_paginate_set()
    {
        Tenant::factory()->count(15)->create();

        $dto = TenantRepositoryDTO::fromArray([]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(15, $tenants->total());
        $this->assertCount(10, $tenants->items());
    }

    #[Test]
    public function it_gets_all_tenants_when_perpage_is_all()
    {
        Tenant::factory()->count(12)->create();

        $dto = TenantRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getTenants($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_tenants_when_no_filter_with_order_column_and_order_direction_set()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'TenantC']);
        $tenant2 = Tenant::factory()->create(['name' => 'TenantA']);
        $tenant3 = Tenant::factory()->create(['name' => 'TenantB']);

        $dto = TenantRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(3, $tenants->total());
        $this->assertCount(3, $tenants->items());
        $this->assertEquals($tenant1->name, $tenants[0]->name);
        $this->assertEquals($tenant3->name, $tenants[1]->name);
        $this->assertEquals($tenant2->name, $tenants[2]->name);
    }

    #[Test]
    public function it_gets_tenant_by_id()
    {
        $tenant = Tenant::factory()->create(['name' => 'Specific Tenant']);

        $foundTenant = $this->repository->getTenantById($tenant->id);

        $this->assertNotNull($foundTenant);
        $this->assertEquals('Specific Tenant', $foundTenant->name);
        $this->assertEquals($tenant->id, $foundTenant->id);
    }

    #[Test]
    public function it_updates_tenant()
    {
        $tenant = Tenant::factory()->create([
            'name' => 'Old Name',
        ]);

        $dto = TenantRepositoryDTO::fromArray([
            'name' => 'New Name',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $updatedTenant = $this->repository->update($dto, $tenant);

        $this->assertEquals('New Name', $updatedTenant->name);
        $this->assertEquals('#FF5733', $updatedTenant->dominant_color);
        $this->assertEquals('#3498DB', $updatedTenant->secondary_color);
        $this->assertDatabaseHas('tenants', [
            'id' => $tenant->id,
            'name' => 'New Name'
        ]);
    }

    #[Test]
    public function it_deletes_tenant()
    {
        $tenant = Tenant::factory()->create();
        $tenantId = $tenant->id;

        $this->repository->delete($tenant);

        $this->assertSoftDeleted('tenants', ['id' => $tenantId]);
    }

    #[Test]
    public function it_gets_default_tenant_by_id()
    {
        $defaultTenant = Tenant::factory()->create(['is_default' => 1]);
        Tenant::factory()->count(3)->create();

        $tenant = $this->repository->getDefaultTenant();

        $this->assertNotNull($tenant);
        $this->assertEquals($defaultTenant->id, $tenant->id);
    }

    #[Test]
    public function it_returns_null_when_default_tenant_id_does_not_exist()
    {
        Tenant::factory()->count(3)->create();

        $dto = TenantRepositoryDTO::fromArray(['id' => 999]);

        $tenant = $this->repository->getDefaultTenant($dto);

        $this->assertNull($tenant);
    }

    #[Test]
    public function it_gets_tenant_by_user_id()
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id]);

        $dto = TenantRepositoryDTO::fromArray(['user_id' => $user->id]);

        $result = $this->repository->getTenantByUserId($dto);

        $this->assertNotNull($result);
        $this->assertEquals($tenant->id, $result->id);
    }

    #[Test]
    public function it_returns_null_when_user_has_no_tenant()
    {
        $user = User::factory()->create(['tenant_id' => null]);

        $dto = TenantRepositoryDTO::fromArray(['user_id' => $user->id]);

        $result = $this->repository->getTenantByUserId($dto);

        $this->assertNull($result);
    }

    #[Test]
    public function it_gets_tenants_by_dominant_color()
    {
        Tenant::factory()->create(['name' => 'Tenant A', 'dominant_color' => '#FF5733']);
        Tenant::factory()->create(['name' => 'Tenant B', 'dominant_color' => '#3498DB']);
        Tenant::factory()->create(['name' => 'Tenant C', 'dominant_color' => '#FF5733']);

        $dto = TenantRepositoryDTO::fromArray([
            'dominant_color' => '#FF5733',
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(2, $tenants->total());
        foreach ($tenants as $tenant) {
            $this->assertEquals('#FF5733', $tenant->dominant_color);
        }
    }

    #[Test]
    public function it_gets_tenants_by_secondary_color()
    {
        Tenant::factory()->create(['name' => 'Tenant A', 'secondary_color' => '#3498DB']);
        Tenant::factory()->create(['name' => 'Tenant B', 'secondary_color' => '#E74C3C']);

        $dto = TenantRepositoryDTO::fromArray([
            'secondary_color' => '#3498DB',
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(1, $tenants->total());
        $this->assertEquals('#3498DB', $tenants->first()->secondary_color);
    }

    #[Test]
    public function it_gets_tenants_with_multiple_filters()
    {
        Tenant::factory()->create([
            'name' => 'Alpha Tenant Filter 1',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);
        Tenant::factory()->create([
            'name' => 'Beta Tenant Filter',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#E74C3C',
        ]);
        Tenant::factory()->create([
            'name' => 'Alpha Tenant Filter 2',
            'dominant_color' => '#E74C3C',
            'secondary_color' => '#3498DB',
        ]);

        $dto = TenantRepositoryDTO::fromArray([
            'name' => 'Alpha Tenant Filter 1',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals(1, $tenants->total());
        $tenant = $tenants->first();
        $this->assertEquals('Alpha Tenant Filter 1', $tenant->name);
        $this->assertEquals('#FF5733', $tenant->dominant_color);
        $this->assertEquals('#3498DB', $tenant->secondary_color);
    }

    #[Test]
    public function it_gets_tenants_ordered_by_created_at_ascending()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'First', 'created_at' => now()->subDays(3)]);
        $tenant2 = Tenant::factory()->create(['name' => 'Second', 'created_at' => now()->subDays(1)]);
        $tenant3 = Tenant::factory()->create(['name' => 'Third', 'created_at' => now()->subDays(2)]);

        $dto = TenantRepositoryDTO::fromArray([
            'orderColumn' => 'created_at',
            'orderDirection' => OrderDirection::ASC,
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals($tenant1->id, $tenants[0]->id);
        $this->assertEquals($tenant3->id, $tenants[1]->id);
        $this->assertEquals($tenant2->id, $tenants[2]->id);
    }

    #[Test]
    public function it_gets_tenants_ordered_by_updated_at_descending()
    {
        $tenant1 = Tenant::factory()->create(['name' => 'First', 'updated_at' => now()->subDays(3)]);
        $tenant2 = Tenant::factory()->create(['name' => 'Second', 'updated_at' => now()->subDays(1)]);
        $tenant3 = Tenant::factory()->create(['name' => 'Third', 'updated_at' => now()->subDays(2)]);

        $dto = TenantRepositoryDTO::fromArray([
            'orderColumn' => 'updated_at',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $tenants = $this->repository->getTenants($dto);

        $this->assertEquals($tenant2->id, $tenants[0]->id);
        $this->assertEquals($tenant3->id, $tenants[1]->id);
        $this->assertEquals($tenant1->id, $tenants[2]->id);
    }

    #[Test]
    public function it_changes_default_tenant()
    {
        $oldDefault = Tenant::factory()->create(['is_default' => true]);
        $newDefault = Tenant::factory()->create(['is_default' => false]);

        $result = $this->repository->changeDefaultTenant($newDefault);

        $this->assertInstanceOf(Tenant::class, $result);
        $this->assertEquals($newDefault->id, $result->id);
        $this->assertTrue((bool) $result->is_default);

        $this->assertDatabaseHas('tenants', ['id' => $newDefault->id, 'is_default' => true]);
        $this->assertDatabaseHas('tenants', ['id' => $oldDefault->id, 'is_default' => false]);
    }

    #[Test]
    public function it_ensures_only_one_default_tenant_after_change()
    {
        $oldDefault = Tenant::factory()->create(['is_default' => true]);
        $newDefault = Tenant::factory()->create(['is_default' => false]);
        Tenant::factory()->count(3)->create(['is_default' => false]);

        $this->repository->changeDefaultTenant($newDefault);

        $defaultCount = Tenant::where('is_default', true)->count();
        $this->assertEquals(1, $defaultCount);
        $this->assertDatabaseHas('tenants', ['id' => $oldDefault->id, 'is_default' => false]);
    }
}
