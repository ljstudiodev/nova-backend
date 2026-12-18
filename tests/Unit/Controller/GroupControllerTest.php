<?php

namespace Controller;

use App\Http\Resources\GroupResource;
use App\Models\Group;
use App\Services\Contracts\GroupServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class GroupControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_group_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $group = Group::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($group->take(10), 10,10,1);

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson('/api/groups/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'created_at'
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $course) {
            $this->assertIsInt($course['id']);
            $this->assertIsString($course['name']);
            $this->assertIsString($course['created_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        Group::factory()->count(10)->create();
        $group = Group::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($group->take(8), 10,8,1);

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson('/api/groups/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_groups_list()
    {
        $user = $this->authenticatedUser();
        $groupFiltered = Group::factory()->create(['name' => 'Alpha Group']);
        Group::factory()->create(['name' => 'Beta Group']);

        $paginated = new LengthAwarePaginator([$groupFiltered], 10,8,1);

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson('/api/groups/list?name=Alpha&perPage=10', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($groupFiltered->name, $json[0]['name']);
    }

    #[Test]
    public function it_returns_correct_data_types_for_group_find_by_id()
    {
        $user = $this->authenticatedUser();
        $group = Group::factory()->create();

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldReceive('show')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->getJson("/api/groups/{$group->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_group_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        Group::factory()->create(['name' => 'Beta Group']);

        $response = $this->actingAs($user)->getJson("/api/groups/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_group_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();

        $group = Group::factory()->create();

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldReceive('create')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/groups/create', [
            'name' => 'New Group',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'created_at'
            ]
        ]);
        $response->assertJsonFragment(['name' => $group->name]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_validates_required_field_create()
    {
        $user = $this->authenticatedUser();

        Group::factory()->create(['name' => 'New Group']);

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldNotReceive('create');

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/groups/create', [
            'name' => null,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_group_name_already_exists_create()
    {
        $user = $this->authenticatedUser();

        Group::factory()->create(['name' => 'New Group']);

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldNotReceive('create');

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->postJson('/api/groups/create', [
            'name' => 'New Group',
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
    public function it_updates_group_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $group = Group::factory()->create([
            'name' => 'Group Old',
        ]);
        $group->name = 'Group Update';

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldReceive('update')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->putJson("/api/groups/{$group->id}", [
            'name' => 'Group Update',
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
                'created_at'
            ]
        ]);
        $response->assertJsonFragment(['name' => 'Group Update']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Group Update', $json['name']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_validates_required_field_update()
    {
        $user = $this->authenticatedUser();
        $group = Group::factory()->create();

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldNotReceive('update');

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->putJson("/api/groups/{$group->id}", [
            'name' => null,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_group_name_already_exists_update()
    {
        $user = $this->authenticatedUser();

        Group::factory()->create(['name' => 'Existent Group']);
        $group = Group::factory()->create(['name' => 'New Group']);

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldNotReceive('update');

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->putJson("/api/groups/{$group->id}", [
            'name' => 'Existent Group',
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
    public function it_ignores_it_own_name_and_updates()
    {
        $user = $this->authenticatedUser();
        $group = Group::factory()->create([
            'name' => 'Group Old',
        ]);

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldReceive('update')
            ->once()
            ->andReturn($group);

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->putJson("/api/groups/{$group->id}", [
            'name' => 'Group Old',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => 'Group Old']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Group Old', $json['name']);
    }


    #[Test]
    public function it_deletes_group_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $group = Group::factory()->create();

        $entityService = Mockery::mock(GroupServiceInterface::class);
        $entityService->shouldReceive('delete')->once();

        $this->app->instance(GroupServiceInterface::class, $entityService);

        $response = $this->actingAs($user)->deleteJson("/api/groups/{$group->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/groups/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/groups/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/groups/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/groups/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }
}
