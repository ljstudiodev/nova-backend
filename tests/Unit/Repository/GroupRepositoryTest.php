<?php

namespace Repository;

use App\DTO\Repository\GroupRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Group;
use App\Repositories\Implementation\GroupRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GroupRepositoryTest extends TestCase
{
    private GroupRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(GroupRepository::class);
    }

    #[Test]
    public function it_creates_group()
    {
        $dto = GroupRepositoryDTO::fromArray([
            'name' => 'Test Group',
        ]);

        $entity = $this->repository->create($dto);

        $this->assertInstanceOf(Group::class, $entity);
        $this->assertEquals('Test Group', $entity->name);
        $this->assertDatabaseHas('groups', ['name' => 'Test Group']);
    }

    #[Test]
    public function it_gets_groups_by_name()
    {
        Group::factory()->create(['name' => 'Alpha Group']);
        Group::factory()->create(['name' => 'Beta Group']);
        Group::factory()->create(['name' => 'Gamma Group']);

        $dto = GroupRepositoryDTO::fromArray([
            'name' => 'Alpha Group',
        ]);

        $groups = $this->repository->getGroups($dto);

        $this->assertEquals(1, $groups->total());
        $this->assertCount(1, $groups->items());
        $this->assertEquals('Alpha Group', $groups->first()->name);
    }

    #[Test]
    public function it_gets_groups_by_created_at()
    {
        Group::factory()->create(['created_at' => '2026-01-01']);
        $group1 = Group::factory()->create(['created_at' => '2026-01-03']);
        $group2 = Group::factory()->create(['created_at' => '2026-01-05']);

        $dto = GroupRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $groups = $this->repository->getGroups($dto);

        $this->assertEquals(2, $groups->total());
        $this->assertCount(2, $groups->items());
        $this->assertEquals($group1->name, $groups->first()->name);
        $this->assertEquals($group2->name, $groups->last()->name);
    }

    #[Test]
    public function it_gets_groups_by_updated_at()
    {
        Group::factory()->create(['updated_at' => '2026-01-01']);
        $group1 = Group::factory()->create(['updated_at' => '2026-01-03']);
        $group2 = Group::factory()->create(['updated_at' => '2026-01-05']);

        $dto = GroupRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $groups = $this->repository->getGroups($dto);

        $this->assertEquals(2, $groups->total());
        $this->assertCount(2, $groups->items());
        $this->assertEquals($group1->name, $groups->first()->name);
        $this->assertEquals($group2->name, $groups->last()->name);
    }

    #[Test]
    public function it_gets_all_groups_when_no_filter_with_paginate_set()
    {
        Group::factory()->count(10)->create();

        $dto = GroupRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $groups = $this->repository->getGroups($dto);

        $this->assertEquals(10, $groups->total());
        $this->assertCount(5, $groups->items());
    }

    #[Test]
    public function it_gets_all_groups_when_no_filter_with_no_paginate_set()
    {
        Group::factory()->count(15)->create();

        $dto = GroupRepositoryDTO::fromArray([]);

        $groups = $this->repository->getGroups($dto);

        $this->assertEquals(15, $groups->total());
        $this->assertCount(10, $groups->items());
    }

    #[Test]
    public function it_gets_all_groups_when_perpage_is_all()
    {
        Group::factory()->count(12)->create();

        $dto = GroupRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getGroups($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_groups_when_no_filter_with_order_column_and_order_direction_set()
    {
        $group1 = Group::factory()->create(['name' => 'GroupC']);
        $group2 = Group::factory()->create(['name' => 'GroupA']);
        $group3 = Group::factory()->create(['name' => 'GroupB']);

        $dto = GroupRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $groups = $this->repository->getGroups($dto);

        $this->assertEquals(3, $groups->total());
        $this->assertCount(3, $groups->items());
        $this->assertEquals($group1->name, $groups[0]->name);
        $this->assertEquals($group3->name, $groups[1]->name);
        $this->assertEquals($group2->name, $groups[2]->name);
    }

    #[Test]
    public function it_gets_group_by_id()
    {
        $group = Group::factory()->create(['name' => 'Specific Group']);

        $foundGroup = $this->repository->getGroupById($group->id);

        $this->assertNotNull($foundGroup);
        $this->assertEquals('Specific Group', $foundGroup->name);
        $this->assertEquals($group->id, $foundGroup->id);
    }

    #[Test]
    public function it_updates_group()
    {
        $group = Group::factory()->create([
            'name' => 'Old Name',
        ]);

        $dto = GroupRepositoryDTO::fromArray([
            'name' => 'New Name',
        ]);

        $updatedGroup = $this->repository->update($dto, $group);

        $this->assertEquals('New Name', $updatedGroup->name);
        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'name' => 'New Name'
        ]);
    }

    #[Test]
    public function it_deletes_group()
    {
        $group = Group::factory()->create();
        $groupId = $group->id;

        $this->repository->delete($group);

        $this->assertSoftDeleted('groups', ['id' => $groupId]);
    }
}
