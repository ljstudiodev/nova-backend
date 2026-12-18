<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\EntityRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Entity;
use App\Repositories\Implementation\EntityRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class EntityRepositoryTest extends TestCase
{
    private EntityRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(EntityRepository::class);
    }

    #[Test]
    public function it_creates_entity()
    {
        $dto = EntityRepositoryDTO::fromArray([
            'name' => 'Test Entity',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $entity = $this->repository->create($dto);

        $this->assertInstanceOf(Entity::class, $entity);
        $this->assertEquals('Test Entity', $entity->name);
        $this->assertEquals('#FF5733', $entity->dominant_color);
        $this->assertEquals('#3498DB', $entity->secondary_color);
        $this->assertDatabaseHas('entities', ['name' => 'Test Entity']);
    }

    #[Test]
    public function it_gets_entities_by_name()
    {
        Entity::factory()->create(['name' => 'Alpha Entity']);
        Entity::factory()->create(['name' => 'Beta Entity']);
        Entity::factory()->create(['name' => 'Gamma Entity']);

        $dto = EntityRepositoryDTO::fromArray([
            'name' => 'Alpha Entity',
        ]);

        $entities = $this->repository->getEntities($dto);

        $this->assertEquals(1, $entities->total());
        $this->assertCount(1, $entities->items());
        $this->assertEquals('Alpha Entity', $entities->first()->name);
    }

    #[Test]
    public function it_gets_entities_by_created_at()
    {
        Entity::factory()->create(['created_at' => '2026-01-01']);
        $entity1 = Entity::factory()->create(['created_at' => '2026-01-03']);
        $entity2 = Entity::factory()->create(['created_at' => '2026-01-05']);

        $dto = EntityRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $entities = $this->repository->getEntities($dto);

        $this->assertEquals(2, $entities->total());
        $this->assertCount(2, $entities->items());
        $this->assertEquals($entity1->name, $entities->first()->name);
        $this->assertEquals($entity2->name, $entities->last()->name);
    }

    #[Test]
    public function it_gets_entities_by_updated_at()
    {
        Entity::factory()->create(['updated_at' => '2026-01-01']);
        $entity1 = Entity::factory()->create(['updated_at' => '2026-01-03']);
        $entity2 = Entity::factory()->create(['updated_at' => '2026-01-05']);

        $dto = EntityRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $entities = $this->repository->getEntities($dto);

        $this->assertEquals(2, $entities->total());
        $this->assertCount(2, $entities->items());
        $this->assertEquals($entity1->name, $entities->first()->name);
        $this->assertEquals($entity2->name, $entities->last()->name);
    }

    #[Test]
    public function it_gets_all_entities_when_no_filter_with_paginate_set()
    {
        Entity::factory()->count(10)->create();

        $dto = EntityRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $entities = $this->repository->getEntities($dto);

        $this->assertEquals(10, $entities->total());
        $this->assertCount(5, $entities->items());
    }

    #[Test]
    public function it_gets_all_entities_when_no_filter_with_no_paginate_set()
    {
        Entity::factory()->count(15)->create();

        $dto = EntityRepositoryDTO::fromArray([]);

        $entities = $this->repository->getEntities($dto);

        $this->assertEquals(15, $entities->total());
        $this->assertCount(10, $entities->items());
    }

    #[Test]
    public function it_gets_all_entities_when_perpage_is_all()
    {
        Entity::factory()->count(12)->create();

        $dto = EntityRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getEntities($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_entities_when_no_filter_with_order_column_and_order_direction_set()
    {
        $entity1 = Entity::factory()->create(['name' => 'EntityC']);
        $entity2 = Entity::factory()->create(['name' => 'EntityA']);
        $entity3 = Entity::factory()->create(['name' => 'EntityB']);

        $dto = EntityRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $entities = $this->repository->getEntities($dto);

        $this->assertEquals(3, $entities->total());
        $this->assertCount(3, $entities->items());
        $this->assertEquals($entity1->name, $entities[0]->name);
        $this->assertEquals($entity3->name, $entities[1]->name);
        $this->assertEquals($entity2->name, $entities[2]->name);
    }

    #[Test]
    public function it_gets_entity_by_id()
    {
        $entity = Entity::factory()->create(['name' => 'Specific Entity']);

        $foundEntity = $this->repository->getEntityById($entity->id);

        $this->assertNotNull($foundEntity);
        $this->assertEquals('Specific Entity', $foundEntity->name);
        $this->assertEquals($entity->id, $foundEntity->id);
    }

    #[Test]
    public function it_updates_entity()
    {
        $entity = Entity::factory()->create([
            'name' => 'Old Name',
        ]);

        $dto = EntityRepositoryDTO::fromArray([
            'name' => 'New Name',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ]);

        $updatedEntity = $this->repository->update($dto, $entity);

        $this->assertEquals('New Name', $updatedEntity->name);
        $this->assertEquals('#FF5733', $updatedEntity->dominant_color);
        $this->assertEquals('#3498DB', $updatedEntity->secondary_color);
        $this->assertDatabaseHas('entities', [
            'id' => $entity->id,
            'name' => 'New Name'
        ]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $entity = Entity::factory()->create([
            'name' => 'Original Name',
            'dominant_color' => '#000000',
            'secondary_color' => '#FFFFFF',
        ]);

        $dto = EntityRepositoryDTO::fromArray([
            'name' => 'Updated Name',
        ]);

        $updatedEntity = $this->repository->update($dto, $entity);

        $this->assertEquals('Updated Name', $updatedEntity->name);
        $this->assertEquals('#000000', $updatedEntity->dominant_color);
        $this->assertEquals('#FFFFFF', $updatedEntity->secondary_color);
    }

    #[Test]
    public function it_deletes_entity()
    {
        $entity = Entity::factory()->create();
        $entityId = $entity->id;

        $this->repository->delete($entity);

        $this->assertSoftDeleted('entities', ['id' => $entityId]);
    }
}
