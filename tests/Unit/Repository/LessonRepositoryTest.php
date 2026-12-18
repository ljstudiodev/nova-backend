<?php

namespace Repository;

use App\DTO\Repository\Lesson\LessonAttachmentRepositoryDTO;
use App\DTO\Repository\Lesson\LessonRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Lesson;
use App\Models\Node;
use App\Repositories\Implementation\LessonRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonRepositoryTest extends TestCase
{
    private LessonRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(LessonRepository::class);
    }

    #[Test]
    public function it_creates_lesson()
    {
        $dto = LessonRepositoryDTO::fromArray([
            'name' => 'Test Lesson',
            'node_id' => Node::factory()->create()->id,
            'order' => 1,
        ]);

        $lesson = $this->repository->create($dto);

        $this->assertInstanceOf(Lesson::class, $lesson);
        $this->assertEquals($dto->name, $lesson->name);
        $this->assertEquals($dto->node_id, $lesson->node_id);
        $this->assertNull($lesson->video_path);
        $this->assertDatabaseHas('lessons', ['name' => $dto->name]);
    }

    #[Test]
    public function it_gets_lessons_by_name()
    {
        Lesson::factory()->create(['name' => 'Alpha Lesson']);
        Lesson::factory()->create(['name' => 'Beta Lesson']);
        Lesson::factory()->create(['name' => 'Gamma Lesson']);

        $dto = LessonRepositoryDTO::fromArray([
            'name' => 'Alpha Lesson',
        ]);

        $lessons = $this->repository->getLessons($dto);

        $this->assertEquals(1, $lessons->total());
        $this->assertCount(1, $lessons->items());
        $this->assertEquals('Alpha Lesson', $lessons->first()->name);
    }

    #[Test]
    public function it_gets_lessons_by_one_node_id()
    {
        $node = Node::factory()->create();
        Lesson::factory()->create(['node_id' => $node->id]);
        Lesson::factory()->create();
        Lesson::factory()->create();

        $dto = LessonRepositoryDTO::fromArray([
            'node_id' => $node->id,
        ]);

        $lessons = $this->repository->getLessons($dto);

        $this->assertEquals(1, $lessons->total());
        $this->assertCount(1, $lessons->items());
        $this->assertEquals($node->name, $lessons->first()->node->name);
    }

    #[Test]
    public function it_gets_lessons_by_multiple_node_id()
    {
        $node1 = Node::factory()->create();
        $node2 = Node::factory()->create();
        Lesson::factory()->create(['node_id' => $node1->id]);
        Lesson::factory()->create(['node_id' => $node2->id]);
        Lesson::factory()->create();

        $dto = LessonRepositoryDTO::fromArray([
            'node_id' => [$node1->id, $node2->id],
        ]);

        $lessons = $this->repository->getLessons($dto);

        $this->assertEquals(2, $lessons->total());
        $this->assertCount(2, $lessons->items());
        $this->assertEquals($node1->name, $lessons->first()->node->name);
        $this->assertEquals($node2->name, $lessons->last()->node->name);
    }

    #[Test]
    public function it_gets_lessons_by_created_at()
    {
        Lesson::factory()->create(['created_at' => '2026-01-01']);
        $lesson1 = Lesson::factory()->create(['created_at' => '2026-01-03']);
        $lesson2 = Lesson::factory()->create(['created_at' => '2026-01-05']);

        $dto = LessonRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $lessons = $this->repository->getLessons($dto);

        $this->assertEquals(2, $lessons->total());
        $this->assertCount(2, $lessons->items());
        $this->assertEquals($lesson1->name, $lessons->first()->name);
        $this->assertEquals($lesson2->name, $lessons->last()->name);
    }

    #[Test]
    public function it_gets_lessons_by_updated_at()
    {
        Lesson::factory()->create(['updated_at' => '2026-01-01']);
        $lesson1 = Lesson::factory()->create(['updated_at' => '2026-01-03']);
        $lesson2 = Lesson::factory()->create(['updated_at' => '2026-01-05']);

        $dto = LessonRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $lessons = $this->repository->getLessons($dto);

        $this->assertEquals(2, $lessons->total());
        $this->assertCount(2, $lessons->items());
        $this->assertEquals($lesson1->name, $lessons->first()->name);
        $this->assertEquals($lesson2->name, $lessons->last()->name);
    }

    #[Test]
    public function it_gets_all_lessons_when_no_filter_with_paginate_set()
    {
        Lesson::factory()->count(10)->create();

        $dto = LessonRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $lessons = $this->repository->getLessons($dto);

        $this->assertEquals(10, $lessons->total());
        $this->assertCount(5, $lessons->items());
    }

    #[Test]
    public function it_gets_all_lessons_when_no_filter_with_no_paginate_set()
    {
        Lesson::factory()->count(15)->create();

        $dto = LessonRepositoryDTO::fromArray([]);

        $lessons = $this->repository->getLessons($dto);

        $this->assertEquals(15, $lessons->total());
        $this->assertCount(10, $lessons->items());
    }

    #[Test]
    public function it_gets_all_lessons_when_perpage_is_all()
    {
        Lesson::factory()->count(12)->create();

        $dto = LessonRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getLessons($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_lessons_when_no_filter_with_order_column_and_order_direction_set()
    {
        $lesson1 = Lesson::factory()->create(['name' => 'LessonC']);
        $lesson2 = Lesson::factory()->create(['name' => 'LessonA']);
        $lesson3 = Lesson::factory()->create(['name' => 'LessonB']);

        $dto = LessonRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $lessons = $this->repository->getLessons($dto);

        $this->assertEquals(3, $lessons->total());
        $this->assertCount(3, $lessons->items());
        $this->assertEquals($lesson1->name, $lessons[0]->name);
        $this->assertEquals($lesson3->name, $lessons[1]->name);
        $this->assertEquals($lesson2->name, $lessons[2]->name);
    }

    #[Test]
    public function it_gets_lesson_by_id()
    {
        $lesson = Lesson::factory()->create(['name' => 'Specific Lesson']);

        $foundLesson = $this->repository->getLessonById($lesson->id);

        $this->assertNotNull($foundLesson);
        $this->assertEquals('Specific Lesson', $foundLesson->name);
        $this->assertEquals($lesson->id, $foundLesson->id);
    }

    #[Test]
    public function it_updates_lesson()
    {
        $oldNode = Node::factory()->create();
        $newNode = Node::factory()->create();

        $lesson = Lesson::factory()->create([
            'name' => 'Test Lesson',
            'node_id' => $oldNode->id,
            'video_path' => 'http://vimeo.com/api/v2/video.teste',
            'order' => 1,
        ]);

        $dto = LessonRepositoryDTO::fromArray([
            'name' => 'New Lesson',
            'node_id' => $newNode->id,
            'order' => 1,
        ]);

        $updatedLesson = $this->repository->update($dto, $lesson);

        $this->assertEquals($dto->name, $updatedLesson->name);
        // video_path só é gravado pelo webhook do Azure: o update não altera o valor existente
        $this->assertEquals('http://vimeo.com/api/v2/video.teste', $updatedLesson->video_path);
        $this->assertEquals($dto->node_id, $updatedLesson->node_id);
        $this->assertDatabaseHas('lessons', [
            'id' => $lesson->id,
            'name' => $dto->name
        ]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldNode = Node::factory()->create();

        $entity = Lesson::factory()->create([
            'name' => 'Original Name',
            'video_path' => 'https://vimeo/teste',
            'node_id' => $oldNode->id,
            'order' => 1,
        ]);

        $dto = LessonRepositoryDTO::fromArray([
            'name' => 'Updated Name',
            'order' => 1,
        ]);

        $updatedEntity = $this->repository->update($dto, $entity);

        $this->assertEquals('Updated Name', $updatedEntity->name);
        $this->assertEquals('https://vimeo/teste', $updatedEntity->video_path);
        $this->assertEquals($oldNode->id, $updatedEntity->node_id);
    }

    #[Test]
    public function it_deletes_lesson()
    {
        $lesson = Lesson::factory()->create();
        $lessonId = $lesson->id;

        $this->repository->delete($lesson);

        $this->assertSoftDeleted('lessons', ['id' => $lessonId]);
    }

    #[Test]
    public function it_reorders_lessons_when_moving_down()
    {
        $node = Node::factory()->create();

        $lesson1 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 1]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 2]);
        $lesson3 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 3]);
        $lesson4 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 4]);
        $lesson5 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 5]);

        $this->repository->syncOrderLessonsOnUpdate($node->id, 1, 4);

        $this->assertEquals(1, $lesson2->fresh()->order);
        $this->assertEquals(2, $lesson3->fresh()->order);
        $this->assertEquals(3, $lesson4->fresh()->order);
        $this->assertEquals(5, $lesson5->fresh()->order);
    }

    #[Test]
    public function it_reorders_lessons_when_moving_up()
    {
        $node = Node::factory()->create();

        $lesson1 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 1]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 2]);
        $lesson3 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 3]);
        $lesson4 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 4]);
        $lesson5 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 5]);

        $this->repository->syncOrderLessonsOnUpdate($node->id, 5, 2);

        $this->assertEquals(1, $lesson1->fresh()->order);
        $this->assertEquals(3, $lesson2->fresh()->order);
        $this->assertEquals(4, $lesson3->fresh()->order);
        $this->assertEquals(5, $lesson4->fresh()->order);
    }
}
