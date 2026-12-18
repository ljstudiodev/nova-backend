<?php

namespace Tests\Unit\Repository;

use App\Models\Exam;
use App\DTO\Repository\NodeRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Course;
use App\Models\Node;
use App\Repositories\Implementation\NodeRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NodeRepositoryTest extends TestCase
{
    private NodeRepository $repository;

    protected function setUp(): void{
        parent::setUp();
        $this->repository = app()->make(NodeRepository::class);
    }

    #[Test]
    public function it_creates_node()
    {
        $course = Course::factory()->create();
        $dto = NodeRepositoryDTO::fromArray([
            'name' => 'Test Node',
            'course_id' => $course->id,
            'order' => 1,
        ]);

        $node = $this->repository->create($dto);

        $this->assertInstanceOf(Node::class, $node);
        $this->assertEquals($dto->name, $node->name);
        $this->assertEquals($dto->course_id, $node->course_id);
        $this->assertDatabaseHas('nodes', ['name' => $dto->name]);
    }

    #[Test]
    public function it_gets_nodes_by_name()
    {
        Node::factory()->create(['name' => 'Alpha Node']);
        Node::factory()->create(['name' => 'Beta Node']);
        Node::factory()->create(['name' => 'Gamma Node']);

        $dto = NodeRepositoryDTO::fromArray([
            'name' => 'Alpha Node',
        ]);

        $nodes = $this->repository->getNodes($dto);

        $this->assertEquals(1, $nodes->total());
        $this->assertCount(1, $nodes->items());
        $this->assertEquals($dto->name, $nodes->first()->name);
    }

    #[Test]
    public function it_gets_nodes_by_one_course_id()
    {
        $course = Course::factory()->create();
        Node::factory()->create(['course_id' => $course->id]);
        Node::factory()->create();
        Node::factory()->create();

        $dto = NodeRepositoryDTO::fromArray([
            'course_id' => $course->id,
        ]);

        $nodes = $this->repository->getNodes($dto);

        $this->assertEquals(1, $nodes->total());
        $this->assertCount(1, $nodes->items());
        $this->assertEquals($course->name, $nodes->first()->course->name);
    }

    #[Test]
    public function it_gets_nodes_by_multiple_course_id()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        Node::factory()->create(['course_id' => $course1->id]);
        Node::factory()->create(['course_id' => $course2->id]);
        Node::factory()->create();

        $dto = NodeRepositoryDTO::fromArray([
            'course_id' => [$course1->id, $course2->id],
        ]);

        $nodes = $this->repository->getNodes($dto);

        $this->assertEquals(2, $nodes->total());
        $this->assertCount(2, $nodes->items());
        $this->assertEquals($course1->name, $nodes->first()->course->name);
        $this->assertEquals($course2->name, $nodes->last()->course->name);
    }

    #[Test]
    public function it_gets_nodes_by_created_at()
    {
        Node::factory()->create(['created_at' => '2026-01-01']);
        $node1 = Node::factory()->create(['created_at' => '2026-01-03']);
        $node2 = Node::factory()->create(['created_at' => '2026-01-05']);

        $dto = NodeRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $nodes = $this->repository->getNodes($dto);

        $this->assertEquals(2, $nodes->total());
        $this->assertCount(2, $nodes->items());
        $this->assertEquals($node1->name, $nodes->first()->name);
        $this->assertEquals($node2->name, $nodes->last()->name);
    }

    #[Test]
    public function it_gets_nodes_by_updated_at()
    {
        Node::factory()->create(['updated_at' => '2026-01-01']);
        $node1 = Node::factory()->create(['updated_at' => '2026-01-03']);
        $node2 = Node::factory()->create(['updated_at' => '2026-01-05']);

        $dto = NodeRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $nodes = $this->repository->getNodes($dto);

        $this->assertEquals(2, $nodes->total());
        $this->assertCount(2, $nodes->items());
        $this->assertEquals($node1->name, $nodes->first()->name);
        $this->assertEquals($node2->name, $nodes->last()->name);
    }

    #[Test]
    public function it_gets_all_nodes_when_no_filter_with_paginate_set()
    {
        Node::factory()->count(10)->create();

        $dto = NodeRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $nodes = $this->repository->getNodes($dto);

        $this->assertEquals(10, $nodes->total());
        $this->assertCount(5, $nodes->items());
    }

    #[Test]
    public function it_gets_all_nodes_when_no_filter_with_no_paginate_set()
    {
        Node::factory()->count(15)->create();

        $dto = NodeRepositoryDTO::fromArray([]);

        $nodes = $this->repository->getNodes($dto);

        $this->assertEquals(15, $nodes->total());
        $this->assertCount(10, $nodes->items());
    }

    #[Test]
    public function it_gets_all_nodes_when_perpage_is_all()
    {
        Node::factory()->count(12)->create();

        $dto = NodeRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getNodes($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_nodes_when_no_filter_with_order_column_and_order_direction_set()
    {
        $node1 = Node::factory()->create(['name' => 'NodeC']);
        $node2 = Node::factory()->create(['name' => 'NodeA']);
        $node3 = Node::factory()->create(['name' => 'NodeB']);

        $dto = NodeRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $nodes = $this->repository->getNodes($dto);

        $this->assertEquals(3, $nodes->total());
        $this->assertCount(3, $nodes->items());
        $this->assertEquals($node1->name, $nodes[0]->name);
        $this->assertEquals($node3->name, $nodes[1]->name);
        $this->assertEquals($node2->name, $nodes[2]->name);
    }

    #[Test]
    public function it_gets_node_by_id()
    {
        $node = Node::factory()->create(['name' => 'Specific Node']);

        $foundNode = $this->repository->getNodeById($node->id);

        $this->assertNotNull($foundNode);
        $this->assertEquals($node->name, $foundNode->name);
        $this->assertEquals($node->id, $foundNode->id);
    }

    #[Test]
    public function it_updates_node()
    {
        $course = Course::factory()->create();

        $node = Node::factory()->create([
            'name' => 'Old Name',
            'course_id' => $course->id,
            'order' => 1,
        ]);

        $dto = NodeRepositoryDTO::fromArray([
            'name' => 'New Name',
            'course_id' => $course->id,
            'order' => 1,
        ]);

        $updatedNode = $this->repository->update($dto, $node);

        $this->assertEquals($dto->name, $updatedNode->name);
        $this->assertEquals($dto->course_id, $updatedNode->course_id);
        $this->assertDatabaseHas('nodes', [
            'id' => $node->id,
            'name' => 'New Name'
        ]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $course = Course::factory()->create();

        $node = Node::factory()->create([
            'name' => 'Original Name',
            'course_id' => $course->id,
            'order' => 1,
        ]);

        $dto = NodeRepositoryDTO::fromArray([
            'name' => 'Updated Name',
            'order' => 1,
        ]);

        $updatedNode = $this->repository->update($dto, $node);

        $this->assertEquals($dto->name, $updatedNode->name);
        $this->assertEquals($course->id, $updatedNode->course_id);
    }

    #[Test]
    public function it_deletes_node()
    {
        $node = Node::factory()->create();
        $nodeId = $node->id;

        $this->repository->delete($node);

        $this->assertSoftDeleted('nodes', ['id' => $nodeId]);
    }

    #[Test]
    public function it_reorders_nodes_when_moving_down()
    {
        $course = Course::factory()->create();

        $node1 = Node::factory()->create(['course_id' => $course->id, 'order' => 1]);
        $node2 = Node::factory()->create(['course_id' => $course->id, 'order' => 2]);
        $node3 = Node::factory()->create(['course_id' => $course->id, 'order' => 3]);
        $node4 = Node::factory()->create(['course_id' => $course->id, 'order' => 4]);
        $node5 = Node::factory()->create(['course_id' => $course->id, 'order' => 5]);

        $this->repository->syncOrderNodesOnUpdate($course->id, 2, 4);

        $this->assertEquals(1, $node1->fresh()->order);
        $this->assertEquals(2, $node2->fresh()->order);
        $this->assertEquals(2, $node3->fresh()->order);
        $this->assertEquals(3, $node4->fresh()->order);
        $this->assertEquals(5, $node5->fresh()->order);
    }

    #[Test]
    public function it_reorders_nodes_when_moving_up()
    {
        $course = Course::factory()->create();

        $node1 = Node::factory()->create(['course_id' => $course->id, 'order' => 1]);
        $node2 = Node::factory()->create(['course_id' => $course->id, 'order' => 2]);
        $node3 = Node::factory()->create(['course_id' => $course->id, 'order' => 3]);
        $node4 = Node::factory()->create(['course_id' => $course->id, 'order' => 4]);
        $node5 = Node::factory()->create(['course_id' => $course->id, 'order' => 5]);

        $this->repository->syncOrderNodesOnUpdate($course->id, 5, 2);

        $this->assertEquals(1, $node1->fresh()->order);
        $this->assertEquals(3, $node2->fresh()->order);
        $this->assertEquals(4, $node3->fresh()->order);
        $this->assertEquals(5, $node4->fresh()->order);
        $this->assertEquals(5, $node5->fresh()->order);
    }

    private function nodeWithExam(bool $examActive): Node
    {
        $node = Node::factory()->create();
        Exam::factory()->create([
            'node_id' => $node->id,
            'course_id' => null,
            'is_active' => $examActive,
        ]);

        return $node;
    }

    #[Test]
    public function it_loads_exam_active_relation_only_with_the_active_exam_on_list()
    {
        $withActive = $this->nodeWithExam(true);
        $withInactive = $this->nodeWithExam(false);

        $dto = NodeRepositoryDTO::fromArray(['perPage' => 'all']);
        $nodes = $this->repository->getNodes($dto)->keyBy('id');

        $this->assertTrue($nodes[$withActive->id]->relationLoaded('examActive'));
        $this->assertNotNull($nodes[$withActive->id]->examActive);
        $this->assertNull($nodes[$withInactive->id]->examActive);
    }

    #[Test]
    public function it_loads_exam_regardless_of_is_active_when_exam_active_is_not_informed_on_list()
    {
        $withActive = $this->nodeWithExam(true);
        $withInactive = $this->nodeWithExam(false);

        $dto = NodeRepositoryDTO::fromArray(['perPage' => 'all']);
        $nodes = $this->repository->getNodes($dto)->keyBy('id');

        $this->assertNotNull($nodes[$withActive->id]->exam);
        $this->assertNotNull($nodes[$withInactive->id]->exam);
    }

    #[Test]
    public function it_keeps_the_node_in_the_list_when_its_exam_is_filtered_out()
    {
        $this->nodeWithExam(false);

        $dto = NodeRepositoryDTO::fromArray(['exam_active' => true]);

        $this->assertEquals(1, $this->repository->getNodes($dto)->total());
    }

    #[Test]
    public function it_shows_node_with_exam_active_relation_only_with_the_active_exam()
    {
        $withActive = $this->nodeWithExam(true);
        $withInactive = $this->nodeWithExam(false);

        $dto = NodeRepositoryDTO::fromArray([]);

        $this->assertNotNull($this->repository->showNodeById($dto, $withActive->id)->examActive);
        $this->assertNull($this->repository->showNodeById($dto, $withInactive->id)->examActive);
    }

    #[Test]
    public function it_shows_node_with_exam_regardless_of_is_active_when_exam_active_is_not_informed()
    {
        $withInactive = $this->nodeWithExam(false);

        $found = $this->repository->showNodeById(NodeRepositoryDTO::fromArray([]), $withInactive->id);

        $this->assertNotNull($found->exam);
        $this->assertTrue($found->relationLoaded('course'));
    }

    #[Test]
    public function it_throws_when_showing_non_existent_node()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);

        $this->repository->showNodeById(NodeRepositoryDTO::fromArray([]), 999999);
    }
}
