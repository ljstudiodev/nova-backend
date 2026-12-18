<?php

namespace Service;

use App\DTO\Service\EntityServiceDTO;
use App\Jobs\AzureBlobDeleteJob;
use App\Models\Entity;
use App\Repositories\Contracts\EntityRepositoryInterface;
use App\Services\Implementation\EntityService;
use App\Validators\EntityValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Queue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EntityServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_entity_list_and_default_paginate_qtd()
    {
        $entity = Entity::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($entity->take(10), 10,10,1);

        $dto = EntityServiceDTO::fromArray([]);

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('getEntities')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($entity[$key]->id, $data->id);
            $this->assertEquals($entity[$key]->name, $data->name);
            $this->assertEquals($entity[$key]->logo, $data->logo);
            $this->assertEquals($entity[$key]->created_at, $data->created_at);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $entity = Entity::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($entity->take(8), 10,8,1);

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('getEntities')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $dto = EntityServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new EntityService($entityRepository, new EntityValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_entities_list()
    {
        $entityFiltered = Entity::factory()->create(['name' => 'Alpha Entity']);
        Entity::factory()->create(['name' => 'Beta Entity']);
        $paginated = new LengthAwarePaginator(collect([$entityFiltered]), 10,8,1);

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('getEntities')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $dto = EntityServiceDTO::fromArray([
            'name' => $entityFiltered->name
        ]);

        $service = new EntityService($entityRepository, new EntityValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($entityFiltered->name, $result->items()[0]->name);
    }

    #[Test]
    public function it_returns_correct_data_types_for_entities_find_by_id()
    {
        $entity = Entity::factory()->create();

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('getEntityById')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $data = $service->show($entity->id);

        $this->assertEquals($entity->id, $data->id);
        $this->assertEquals($entity->name, $data->name);
        $this->assertEquals($entity->logo, $data->logo);
        $this->assertEquals($entity->created_at, $data->created_at);
    }

    #[Test]
    public function it_returns_for_non_existent_entity_find_by_id()
    {
        $randomId = random_int(2,10);
        Entity::factory()->create(['id' => 1]);
        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('getEntityById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $this->expectException(ModelNotFoundException::class);
        $service = new EntityService($entityRepository, new EntityValidator());
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_entity_and_returns_correct_structure()
    {
        $entity = Entity::factory()->create();

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('create')
            ->once()
            ->andReturn($entity);
        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $dto = EntityServiceDTO::fromArray([
            'name' => 'Entity',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $data = $service->create($dto);

        $this->assertEquals($entity->id, $data->id);
        $this->assertEquals($entity->name, $data->name);
        $this->assertEquals($entity->logo, $data->logo);
        $this->assertEquals($entity->created_at, $data->created_at);
    }

    #[Test]
    public function it_validates_name_already_exists_create()
    {
        $entityName = 'Existent Entity';
        Entity::factory()->create([
            'name' => $entityName,
        ]);

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldNotReceive('create');

        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $dto = EntityServiceDTO::fromArray([
            'name' => $entityName,
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_entity_and_returns_correct_structure()
    {
        $entity = Entity::factory()->create();

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('getEntityById')
            ->once()
            ->andReturn($entity);
        $entityRepository->shouldReceive('update')
            ->once()
            ->andReturn($entity);
        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $dto = EntityServiceDTO::fromArray([
            'name' => 'Entity',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $data = $service->update($dto, $entity->id);

        $this->assertEquals($entity->id, $data->id);
        $this->assertEquals($entity->name, $data->name);
        $this->assertEquals($entity->logo, $data->logo);
        $this->assertEquals($entity->created_at, $data->created_at);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $entity = Entity::factory()->create([
            'name' => 'Entity Exists'
        ]);

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('getEntityById')
            ->once()
            ->andReturn($entity);
        $entityRepository->shouldReceive('update')
            ->once()
            ->andReturn($entity);
        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $dto = EntityServiceDTO::fromArray([
            'name' => 'Entity Exists',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $data = $service->update($dto, $entity->id);

        $this->assertEquals($entity->id, $data->id);
        $this->assertEquals($entity->name, $data->name);
        $this->assertEquals($entity->logo, $data->logo);
        $this->assertEquals($entity->created_at, $data->created_at);
    }

    #[Test]
    public function it_validates_name_already_exists_update()
    {
        Entity::factory()->create([
            'name' => 'Entity Exists',
        ]);
        $entity = Entity::factory()->create();

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldNotReceive('update');
        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $dto = EntityServiceDTO::fromArray([
            'name' => 'Entity Exists',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $entity->id);
    }

    #[Test]
    public function it_deletes_entity()
    {
        Queue::fake();

        $entity = Entity::factory()->create();

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('delete')
            ->once();
        $entityRepository->shouldReceive('getEntityById')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $service->delete($entity->id);
    }

    #[Test]
    public function it_does_not_dispatch_azure_blob_delete_job_for_logo_on_delete()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $entity = Entity::factory()->create(['logo' => '/blobServices/default/containers/container/blobs/entities/1/logo_2026-01-01.png']);

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldReceive('delete')->once();
        $entityRepository->shouldReceive('getEntityById')
            ->once()
            ->andReturn($entity);

        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $service->delete($entity->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function it_validates_invalid_dominant_color_format_create()
    {
        Entity::factory()->create();

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldNotReceive('create');
        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $dto = EntityServiceDTO::fromArray([
            'name' => 'New Entity',
            'dominant_color' => 'invalid-color',
            'secondary_color' => '#3498DB',
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_invalid_secondary_color_format_create()
    {
        Entity::factory()->create();

        $entityRepository = Mockery::mock(EntityRepositoryInterface::class);
        $entityRepository->shouldNotReceive('create');
        $this->app->instance(EntityRepositoryInterface::class, $entityRepository);

        $service = new EntityService($entityRepository, new EntityValidator());
        $dto = EntityServiceDTO::fromArray([
            'name' => 'New Entity',
            'dominant_color' => '#FF5733',
            'secondary_color' => 'not-a-color',
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }
}
