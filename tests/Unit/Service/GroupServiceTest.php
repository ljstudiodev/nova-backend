<?php

namespace Service;

use App\DTO\Service\GroupServiceDTO;
use App\Models\Group;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Services\Implementation\GroupService;
use App\Validators\GroupValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class GroupServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_group_list_and_default_paginate_qtd()
    {
        $group = Group::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($group->take(10), 10,10,1);

        $dto = GroupServiceDTO::fromArray([]);

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('getGroups')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $service = new GroupService($groupRepository, new GroupValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($group[$key]->id, $data->id);
            $this->assertEquals($group[$key]->name, $data->name);
            $this->assertEquals($group[$key]->created_at, $data->created_at);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $group = Group::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($group->take(8), 10,8,1);

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('getGroups')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $dto = GroupServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new GroupService($groupRepository, new GroupValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_groups_list()
    {
        $groupFiltered = Group::factory()->create(['name' => 'Alpha Group']);
        Group::factory()->create(['name' => 'Beta Group']);
        $paginated = new LengthAwarePaginator(collect([$groupFiltered]), 10,8,1);

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('getGroups')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $dto = GroupServiceDTO::fromArray([
            'name' => $groupFiltered->name
        ]);

        $service = new GroupService($groupRepository, new GroupValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($groupFiltered->name, $result->items()[0]->name);
    }

    #[Test]
    public function it_returns_correct_data_types_for_group_find_by_id()
    {
        $group = Group::factory()->create();

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('getGroupById')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $service = new GroupService($groupRepository, new GroupValidator());
        $data = $service->show($group->id);

        $this->assertEquals($group->id, $data->id);
        $this->assertEquals($group->name, $data->name);
        $this->assertEquals($group->created_at, $data->created_at);
    }

    #[Test]
    public function it_returns_for_non_existent_group_find_by_id()
    {
        $randomId = random_int(2,10);
        Group::factory()->create(['id' => 1]);
        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('getGroupById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $this->expectException(ModelNotFoundException::class);
        $service = new GroupService($groupRepository, new GroupValidator());
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_group_and_returns_correct_structure()
    {
        $group = Group::factory()->create();

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('create')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $service = new GroupService($groupRepository, new GroupValidator());
        $dto = GroupServiceDTO::fromArray([
            'name' => 'Alpha Group',
        ]);
        $data = $service->create($dto);

        $this->assertEquals($group->id, $data->id);
        $this->assertEquals($group->name, $data->name);
        $this->assertEquals($group->created_at, $data->created_at);
    }

    #[Test]
    public function it_validates_name_already_exists_create()
    {
        $groupName = 'Existent Group';
        Group::factory()->create(['name' => $groupName]);

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldNotReceive('create');

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $service = new GroupService($groupRepository, new GroupValidator());
        $dto = GroupServiceDTO::fromArray([
            'name' => $groupName,
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_group_and_returns_correct_structure()
    {
        $group = Group::factory()->create();
        $group->name = 'Updated Group';
        $group->price = 111.11;

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('getGroupById')
            ->once()
            ->andReturn($group);
        $groupRepository->shouldReceive('update')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $service = new GroupService($groupRepository, new GroupValidator());
        $dto = GroupServiceDTO::fromArray([
            'name' => 'Updated Group',
        ]);
        $data = $service->update($dto, $group->id);

        $this->assertEquals($group->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $group = Group::factory()->create();
        $group->name = 'Updated Group';
        $group->price = 111.11;

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('getGroupById')
            ->once()
            ->andReturn($group);
        $groupRepository->shouldReceive('update')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $service = new GroupService($groupRepository, new GroupValidator());
        $dto = GroupServiceDTO::fromArray([
            'name' => 'Updated Group',
        ]);
        $data = $service->update($dto, $group->id);

        $this->assertEquals($group->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
    }

    #[Test]
    public function it_validates_name_already_exists_update()
    {
        $groupName = 'Existent Group';
        Group::factory()->create(['name' => $groupName]);
        $group = Group::factory()->create(['name' => 'New Group']);

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldNotReceive('update');

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $service = new GroupService($groupRepository, new GroupValidator());
        $dto = GroupServiceDTO::fromArray([
            'name' => $groupName,
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $group->id);
    }

    #[Test]
    public function it_deletes_group()
    {
        $group = Group::factory()->create();

        $groupRepository = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepository->shouldReceive('delete')
            ->once()
            ->andReturnNull();
        $groupRepository->shouldReceive('getGroupById')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupRepositoryInterface::class, $groupRepository);

        $service = new GroupService($groupRepository, new GroupValidator());


        $service->delete($group->id);
    }

}
