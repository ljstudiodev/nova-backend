<?php

namespace Controller;

use App\Models\Course;
use App\Models\Entity;
use App\Models\Exam;
use App\Models\Node;
use App\Models\Training;
use App\Services\Contracts\NodeServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NodeControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_node_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $course = Course::factory()->create([
            'training_id' => $training->id
        ]);
        $node = Node::factory()->count(15)->create([
            'course_id' => $course->id,
        ]);
        Exam::factory()->create([
            'node_id' => $node->first()->id,
        ]);


        $paginated = new LengthAwarePaginator($node->take(10), 10,10,1);

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->getJson('/api/nodes/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'course',
                    'exam',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $node) {
            $this->assertIsInt($node['id']);
            $this->assertIsString($node['name']);
            $this->assertIsString($node['created_at']);
            $this->assertIsString($node['updated_at']);
            $this->assertIsArray($node['course']);
            $this->assertArrayHasKey('id', $node['course']);
            $this->assertArrayHasKey('name', $node['course']);
            $this->assertArrayHasKey('price', $node['course']);
            $this->assertArrayHasKey('course_dependency_id', $node['course']);
            $this->assertArrayHasKey('training_id', $node['course']);
            $this->assertArrayHasKey('created_at', $node['course']);
            $this->assertArrayHasKey('updated_at', $node['course']);
            $this->assertTrue(is_array($node['exam']) || is_null($node['exam']));
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($node->take(8), 10,8,1);

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->getJson('/api/nodes/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_nodes_by_one_course_id_list()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $nodeFiltered = Node::factory()->create(['course_id' => $course->id]);
        Node::factory()->create(['course_id' => $course->id]);

        $paginated = new LengthAwarePaginator([$nodeFiltered], 10,8,1);

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->getJson("/api/nodes/list?course_id=$course->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($nodeFiltered->course->id, $json[0]['course']['id']);
    }

    #[Test]
    public function it_filters_nodes_by_multiple_course_id_list()
    {
        $user = $this->authenticatedUser();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $node1 = Node::factory()->create(['course_id' => $course1->id]);
        $node2 = Node::factory()->create(['course_id' => $course2->id]);

        $paginated = new LengthAwarePaginator([$node1, $node2], 10,8,1);

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->getJson("/api/nodes/list?course_id[]=$course1->id&course_id[]~=$course2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($node1->course->id, $json[0]['course']['id']);
        $this->assertEquals($node2->course->id, $json[1]['course']['id']);
    }

    #[Test]
    public function it_fails_filters_nodes_by_course_id_list()
    {
        $user = $this->authenticatedUser();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldNotReceive('list');

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->getJson("/api/nodes/list?course_id[]=$course1->name&course_id[]~=$course2->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The course id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_node_find_by_id()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $course = Course::factory()->create([
            'training_id' => $training->id
        ]);
        $node = Node::factory()->create([
            'course_id' => $course->id,
        ]);

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldReceive('show')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->getJson("/api/nodes/{$node->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
        $this->assertIsArray($json['course']);
        $this->assertArrayHasKey('id', $json['course']);
        $this->assertArrayHasKey('name', $json['course']);
        $this->assertArrayHasKey('price', $json['course']);
        $this->assertArrayHasKey('course_dependency_id', $json['course']);
        $this->assertArrayHasKey('training_id', $json['course']);
        $this->assertArrayHasKey('created_at', $json['course']);
        $this->assertArrayHasKey('updated_at', $json['course']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_node_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/nodes/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_node_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $course = Course::factory()->create([
            'id' => 1,
            'training_id' => $training->id
        ]);
        $node = Node::factory()->create([
            'name' => 'New Node',
            'course_id' => $course->id,
        ]);

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldReceive('create')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->postJson('/api/nodes/create', [
            'name' => 'New Node',
            'course_id' => 1,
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
                'course',
                'created_at',
                'updated_at',
            ]
        ]);
        $response->assertJsonFragment(['name' => 'New Node']);

        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
        $this->assertIsArray($json['course']);
        $this->assertArrayHasKey('id', $json['course']);
        $this->assertArrayHasKey('name', $json['course']);
        $this->assertArrayHasKey('price', $json['course']);
        $this->assertArrayHasKey('course_dependency_id', $json['course']);
        $this->assertArrayHasKey('training_id', $json['course']);
        $this->assertArrayHasKey('created_at', $json['course']);
        $this->assertArrayHasKey('updated_at', $json['course']);
    }

    #[Test]
    public function it_validates_required_fields()
    {
        $user = $this->authenticatedUser();

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldNotReceive('create');

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->postJson('/api/nodes/create', [
            'name' => 'Create Node',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_course_not_exists_create()
    {
        Course::factory()->create(['id' => 1]);

        $user = $this->authenticatedUser();

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldNotReceive('create');

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->postJson('/api/nodes/create', [
            'name' => 'New Course',
            'course_id' => 2,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('course_id'), $json['message']);
    }

    #[Test]
    public function it_updates_node_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create([
            'name' => 'Node Old',
        ]);
        $node->name = 'Node Update';

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldNotReceive('update')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->patchJson("/api/nodes/{$node->id}", [
            'name' => 'Node Update',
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
                'course',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Node Update', $json['name']);
    }

    #[Test]
    public function it_validates_course_not_exists_update()
    {
        $course = Course::factory()->create(['id' => 1]);
        $node = Node::factory()->create([
            'id' => 1,
            'course_id' => $course->id,
        ]);
        $user = $this->authenticatedUser();

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldNotReceive('update');

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->patchJson("/api/nodes/{$node->id}", [
            'course_id' => 2
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('course_id'), $json['message']);
    }

    #[Test]
    public function it_deletes_node_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create();

        $nodeService = Mockery::mock(NodeServiceInterface::class);
        $nodeService->shouldReceive('delete')->once();

        $this->app->instance(NodeServiceInterface::class, $nodeService);

        $response = $this->actingAs($user)->deleteJson("/api/nodes/{$node->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/nodes/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/nodes/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/nodes/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/nodes/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }
}
