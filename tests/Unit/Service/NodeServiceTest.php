<?php

namespace Service;

use App\DTO\Repository\NodeRepositoryDTO;
use App\DTO\Service\NodeServiceDTO;
use App\Models\Course;
use App\Models\Node;
use App\Repositories\Contracts\NodeRepositoryInterface;
use App\Services\Implementation\NodeService;
use App\Validators\NodeValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NodeServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_node_list_and_default_paginate_qtd()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->count(15)->create([
            'course_id' => $course->id,
        ]);
        $paginated = new LengthAwarePaginator($node->take(10), 10,10,1);

        $dto = NodeServiceDTO::fromArray([
            'course_id' => $course->id,
        ]);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('getNodes')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($node[$key]->id, $data->id);
            $this->assertEquals($node[$key]->name, $data->name);
            $this->assertEquals($node[$key]->price, $data->price);
            $this->assertInstanceOf(Course::class, $node[$key]->course);
            $this->assertEquals($node[$key]->course->id, $data->course->id);
            $this->assertEquals($node[$key]->course->name, $data->course->name);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $node = Node::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($node->take(8), 10,8,1);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('getNodes')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $dto = NodeServiceDTO::fromArray([
            'perPage' => 8
        ]);
        $service = new NodeService($nodeRepository, new NodeValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_nodes_by_one_course_id_list()
    {
        $course = Course::factory()->create();
        $nodeFiltered = Node::factory()->create(['course_id' => $course->id]);
        Node::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$nodeFiltered]), 10,8,1);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('getNodes')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $dto = NodeServiceDTO::fromArray([
            'course_id' => $course->id
        ]);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($nodeFiltered->course->id, $result->items()[0]->course->id);
    }

    #[Test]
    public function it_filters_nodes_by_multiple_course_id_list()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $node1 = Node::factory()->create(['course_id' => $course1->id]);
        $node2 = Node::factory()->create(['course_id' => $course2->id]);
        Node::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$node1, $node2]), 10,8,1);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('getNodes')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $dto = NodeServiceDTO::fromArray([
            'course_id' => [$course1->id, $course2->id],
        ]);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($node1->course->id, $result->items()[0]->course->id);
        $this->assertEquals($node2->course->id, $result->items()[1]->course->id);
    }

    #[Test]
    public function it_fails_filters_nodes_by_course_id_list()
    {
        $course = Course::factory()->create();

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldNotReceive('getNodes');

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $dto = NodeServiceDTO::fromArray([
            'course_id' => [$course->name]
        ]);

        $service = new NodeService($nodeRepository, new NodeValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The course id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_node_find_by_id()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create([
            'course_id' => $course->id,
        ]);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('showNodeById')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $data = $service->show(NodeServiceDTO::fromArray([]), $node->id);

        $this->assertEquals($node->id, $data->id);
        $this->assertEquals($node->name, $data->name);
        $this->assertEquals($node->created_at, $data->created_at);
        $this->assertEquals($node->updated_at, $data->updated_at);
        $this->assertInstanceOf(Course::class, $node->course);
        $this->assertEquals($node->course->id, $data->course->id);
        $this->assertEquals($node->course->name, $data->course->name);
    }

    #[Test]
    public function it_returns_for_non_existent_node_find_by_id()
    {
        $randomId = random_int(2,10);
        Node::factory()->create(['id' => 1]);
        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('showNodeById')
            ->once()
            ->with(Mockery::type(NodeRepositoryDTO::class), $randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $this->expectException(ModelNotFoundException::class);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $service->show(NodeServiceDTO::fromArray([]), $randomId);
    }

    #[Test]
    public function it_creates_node_and_returns_correct_structure()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create([
            'course_id' => $course->id,
        ]);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('create')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $dto = NodeServiceDTO::fromArray([
            'name' => 'Alpha Node',
            'course_id' => $course->id,
        ]);
        $data = $service->create($dto);

        $this->assertEquals($node->id, $data->id);
        $this->assertEquals($node->name, $data->name);
        $this->assertEquals($node->created_at, $data->created_at);
        $this->assertEquals($node->updated_at, $data->updated_at);
        $this->assertInstanceOf(Course::class, $node->course);
        $this->assertEquals($node->course->id, $data->course->id);
        $this->assertEquals($node->course->name, $data->course->name);
    }

    #[Test]
    public function it_validates_if_course_exists_on_create()
    {
        $randomId = random_int(2,10);

        $course = Course::factory()->create(['id' => 1]);
        Node::factory()->create([
            'course_id' => $course->id,
        ]);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldNotReceive('create');

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $dto = NodeServiceDTO::fromArray([
            'name' => 'Alpha Node',
            'course_id' => $randomId,
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_node_and_returns_correct_structure()
    {
        $node = Node::factory()->create();
        $node->name = 'Updated Node';

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('getNodeById')
            ->once()
            ->andReturn($node);
        $nodeRepository->shouldReceive('update')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $dto = NodeServiceDTO::fromArray([
            'name' => 'Updated Node',
        ]);
        $data = $service->update($dto, $node->id);

        $this->assertEquals($node->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
    }

    #[Test]
    public function it_ignores_it_own_name_and_updates()
    {
        $node = Node::factory()->create();
        $node->name = 'Updated Node';

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('getNodeById')
            ->once()
            ->andReturn($node);
        $nodeRepository->shouldReceive('update')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());
        $dto = NodeServiceDTO::fromArray([
            'name' => 'Updated Node',
        ]);
        $data = $service->update($dto, $node->id);

        $this->assertEquals($node->id, $data->id);
        $this->assertEquals($dto->name, $data->name);
    }

    #[Test]
    public function it_validates_course_not_exists_update()
    {
        $randomId = random_int(2,10);

        Course::factory()->create(['id' => 1]);
        $node = Node::factory()->create([
            'id' => 1,
            'course_id' => 1,
        ]);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldNotReceive('update');

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $dto = NodeServiceDTO::fromArray([
            'course_id' => $randomId,
        ]);

        $service = new NodeService($nodeRepository, new NodeValidator());

        $this->expectException(ValidationException::class);
        $service->update($dto, $node->id);
    }

    #[Test]
    public function it_deletes_node()
    {
        $node = Node::factory()->create();

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('delete')
            ->once()
            ->andReturnNull();
        $nodeRepository->shouldReceive('getNodeById')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());


        $service->delete($node->id);
    }

    #[Test]
    public function it_updates_node_order_when_order_changes()
    {
        $course = Course::factory()->create();
        $node1 = Node::factory()->create(['course_id' => $course->id, 'order' => 1]);
        $node2 = Node::factory()->create(['course_id' => $course->id, 'order' => 2]);
        $node3 = Node::factory()->create(['course_id' => $course->id, 'order' => 3]);
        $node4 = Node::factory()->create(['course_id' => $course->id, 'order' => 4]);

        $nodeRepository = app(NodeRepositoryInterface::class);
        $service = new NodeService($nodeRepository, new NodeValidator());

        $dto = NodeServiceDTO::fromArray([
            'order' => 4,
        ]);

        $result = $service->update($dto, $node2->id);

        $this->assertEquals(4, $result->order);
        $this->assertEquals(1, $node1->fresh()->order);
        $this->assertEquals(2, $node3->fresh()->order);
        $this->assertEquals(3, $node4->fresh()->order);
    }

    #[Test]
    public function it_reorders_nodes_after_deletion()
    {
        $course = Course::factory()->create();
        $node1 = Node::factory()->create(['course_id' => $course->id, 'order' => 1]);
        $node2 = Node::factory()->create(['course_id' => $course->id, 'order' => 2]);
        $node3 = Node::factory()->create(['course_id' => $course->id, 'order' => 3]);
        $node4 = Node::factory()->create(['course_id' => $course->id, 'order' => 4]);

        $nodeRepository = app(NodeRepositoryInterface::class);
        $service = new NodeService($nodeRepository, new NodeValidator());

        $service->delete($node2->id);

        $this->assertEquals(1, $node1->fresh()->order);
        $this->assertEquals(2, $node3->fresh()->order);
        $this->assertEquals(3, $node4->fresh()->order);
        $this->assertNull(Node::find($node2->id));
    }

    #[Test]
    public function it_does_not_reorder_when_order_is_same()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id, 'order' => 2]);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('getNodeById')
            ->once()
            ->with($node->id)
            ->andReturn($node);
        $nodeRepository->shouldNotReceive('syncOrderNodesOnUpdate');
        $nodeRepository->shouldReceive('update')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());

        $dto = NodeServiceDTO::fromArray([
            'name' => 'Updated Name',
            'order' => 2,
        ]);

        $nodeUpdated = $service->update($dto, $node->id);
        $this->assertEquals($node->order, $nodeUpdated->order);
    }

    #[Test]
    public function it_does_not_reorder_when_new_order_is_null()
    {
        $node = Node::factory()->create(['order' => 2]);

        $nodeRepository = Mockery::mock(NodeRepositoryInterface::class);
        $nodeRepository->shouldReceive('getNodeById')
            ->once()
            ->andReturn($node);
        $nodeRepository->shouldNotReceive('syncOrderNodesOnUpdate');
        $nodeRepository->shouldReceive('update')
            ->once()
            ->andReturn($node);

        $this->app->instance(NodeRepositoryInterface::class, $nodeRepository);

        $service = new NodeService($nodeRepository, new NodeValidator());

        $dto = NodeServiceDTO::fromArray([
            'name' => 'Updated Name',
        ]);

        $nodeUpdated = $service->update($dto, $node->id);
        $this->assertEquals($node->order, $nodeUpdated->order);
    }
}
