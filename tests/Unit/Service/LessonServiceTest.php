<?php

namespace Service;

use App\DTO\Service\LessonServiceDTO;
use App\Jobs\AzureBlobDeleteJob;
use App\Models\Lesson;
use App\Models\Node;
use App\Repositories\Contracts\LessonRepositoryInterface;
use App\Services\Implementation\LessonService;
use App\Validators\LessonValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Queue;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_lesson_list_and_default_paginate_qtd()
    {
        $node = Node::factory()->create();
        $lessons = Lesson::factory()->count(15)->create([
            'node_id' => $node->id,
        ]);

        $paginated = new LengthAwarePaginator($lessons->take(10), 10,10,1);

        $dto = LessonServiceDTO::fromArray([]);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('getLessons')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $service = new LessonService($lessonRepository, new LessonValidator());

        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($lessons[$key]->id, $data->id);
            $this->assertEquals($lessons[$key]->name, $data->name);
            $this->assertInstanceOf(Node::class, $lessons[$key]->node);
            $this->assertEquals($lessons[$key]->video_path, $data->video_path);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $lesson = Lesson::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($lesson->take(8), 10,8,1);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('getLessons')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $dto = LessonServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_lessons_by_one_node_id_list()
    {
        $node = Node::factory()->create();
        $lessonFiltered = Lesson::factory()->create(['node_id' => $node->id]);
        Lesson::factory()->create(['name' => 'Beta Lesson']);
        $paginated = new LengthAwarePaginator(collect([$lessonFiltered]), 10,8,1);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('getLessons')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $dto = LessonServiceDTO::fromArray([
            'node_id' => $node->id
        ]);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($lessonFiltered->node->id, $result->items()[0]->node->id);
    }

    #[Test]
    public function it_filters_lessons_by_multiple_node_id_list()
    {
        $node1 = Node::factory()->create();
        $node2 = Node::factory()->create();
        $lesson1 = Lesson::factory()->create(['node_id' => $node1->id]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node2->id]);
        Lesson::factory()->create(['name' => 'Beta Lesson']);
        $paginated = new LengthAwarePaginator(collect([$lesson1, $lesson2]), 10,8,1);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('getLessons')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $dto = LessonServiceDTO::fromArray([
            'node_id' => [$node1->id, $node2->id]
        ]);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($lesson1->node->id, $result->items()[0]->node->id);
        $this->assertEquals($lesson2->node->id, $result->items()[1]->node->id);
    }

    #[Test]
    public function it_fails_filters_lessons_by_node_id_list()
    {
        $node = Node::factory()->create();

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldNotReceive('getLessons');

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $dto = LessonServiceDTO::fromArray([
            'node_id' => [$node->name]
        ]);

        $service = new LessonService($lessonRepository, new LessonValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The node id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_lessons_find_by_id()
    {
        $lesson = Lesson::factory()->create();

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('showLessonById')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $data = $service->show(LessonServiceDTO::fromArray([]), $lesson->id);

        $this->assertEquals($lesson->id, $data->id);
        $this->assertEquals($lesson->name, $data->name);
        $this->assertInstanceOf(Node::class, $lesson->node);
        $this->assertEquals($lesson->video_path, $data->video_path);
    }

    #[Test]
    public function it_returns_for_non_existent_lesson_find_by_id()
    {
        $randomId = random_int(2,10);
        Lesson::factory()->create(['id' => 1]);
        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('showLessonById')
            ->once()
            ->withArgs(fn ($dto, $id) => $id === $randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $this->expectException(ModelNotFoundException::class);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $service->show(LessonServiceDTO::fromArray([]), $randomId);
    }

    #[Test]
    public function it_creates_lesson_and_returns_correct_structure()
    {
        $node = Node::factory()->create();
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('create')
            ->once()
            ->andReturn($lesson);
        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $dto = LessonServiceDTO::fromArray([
            'name' => 'Entity',
            'node_id' => $node->id,
        ]);

        $data = $service->create($dto);

        $this->assertEquals($lesson->id, $data->id);
        $this->assertEquals($lesson->name, $data->name);
        $this->assertInstanceOf(Node::class, $lesson->node);
    }

    #[Test]
    public function it_validates_name_already_exists_create()
    {
        $lessonName = 'Existent Lesson';
        $node = Node::factory()->create();
        Lesson::factory()->create([
            'name' => $lessonName,
            'node_id' => $node->id,
        ]);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldNotReceive('create');

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $dto = LessonServiceDTO::fromArray([
            'name' => $lessonName,
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_lesson_and_returns_correct_structure()
    {
        Node::factory()->create();
        $lesson = Lesson::factory()->create([
            'node_id' => Node::factory()->create()->id,
            'name' => 'Old Lesson',
        ]);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('getLessonById')
            ->once()
            ->andReturn($lesson);
        $lessonRepository->shouldReceive('update')
            ->once()
            ->andReturn($lesson);
        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $dto = LessonServiceDTO::fromArray([
            'name' => 'Entity',
        ]);

        $data = $service->update($dto, $lesson->id);

        $this->assertEquals($lesson->id, $data->id);
        $this->assertEquals($lesson->name, $data->name);
        $this->assertInstanceOf(Node::class, $lesson->node);
    }

    #[Test]
    public function it_deletes_lesson()
    {
        Queue::fake();

        $lesson = Lesson::factory()->create();

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('delete')
            ->once();
        $lessonRepository->shouldReceive('getLessonById')
            ->once()
            ->andReturn($lesson);
        $lessonRepository->shouldReceive('deleteAttachments')
            ->once();
        $lessonRepository->shouldReceive('decrementLessonOrder')
            ->once();
        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $service = new LessonService($lessonRepository, new LessonValidator());
        $service->delete($lesson->id);
    }

    #[Test]
    public function it_does_not_dispatch_azure_blob_delete_jobs_for_video_thumbnail_and_attachments_on_delete()
    {
        Queue::fake();
        config(['filesystems.disks.azure.container' => 'container']);

        $lesson = Lesson::factory()->create([
            'video_path' => '/blobServices/default/containers/container/blobs/lessons/1/video_2026-01-01.mp4',
            'thumbnail_path' => '/blobServices/default/containers/container/blobs/lessons/1/thumbnail_2026-01-01.jpg',
        ]);
        $attachment = $lesson->attachments()->create([
            'name' => 'file.pdf',
            'file_path' => '/blobServices/default/containers/container/blobs/lessons/1/lesson_attachments/file_2026-01-01.pdf',
        ]);

        $lessonRepository = app(LessonRepositoryInterface::class);
        $service = new LessonService($lessonRepository, new LessonValidator());

        $service->delete($lesson->id);

        Queue::assertNotPushed(AzureBlobDeleteJob::class);
    }

    #[Test]
    public function it_updates_lesson_order_when_order_changes()
    {
        $node = Node::factory()->create();
        $lesson1 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 1]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 2]);
        $lesson3 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 3]);
        $lesson4 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 4]);

        $lessonRepository = app(LessonRepositoryInterface::class);

        $service = new LessonService($lessonRepository, new LessonValidator());

        $dto = LessonServiceDTO::fromArray([
            'order' => 4,
        ]);

        $result = $service->update($dto, $lesson2->id);

        $this->assertEquals(4, $result->order);
        $this->assertEquals(1, $lesson1->fresh()->order);
        $this->assertEquals(2, $lesson3->fresh()->order);
        $this->assertEquals(3, $lesson4->fresh()->order);
    }

    #[Test]
    public function it_reorders_lessons_after_deletion()
    {
        Queue::fake();

        $node = Node::factory()->create();
        $lesson1 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 1]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 2]);
        $lesson3 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 3]);
        $lesson4 = Lesson::factory()->create(['node_id' => $node->id, 'order' => 4]);

        $lessonRepository = app(LessonRepositoryInterface::class);

        $service = new LessonService($lessonRepository, new LessonValidator());

        $service->delete($lesson2->id);

        $this->assertEquals(1, $lesson1->fresh()->order);
        $this->assertEquals(2, $lesson3->fresh()->order);
        $this->assertEquals(3, $lesson4->fresh()->order);
        $this->assertNull(Lesson::find($lesson2->id));
    }

    #[Test]
    public function it_does_not_reorder_when_order_is_same()
    {
        $node = Node::factory()->create();
        $lesson = Lesson::factory()->create(['node_id' => $node->id, 'order' => 2]);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('getLessonById')
            ->once()
            ->with($lesson->id)
            ->andReturn($lesson);
        $lessonRepository->shouldNotReceive('syncOrderLessonsOnUpdate');
        $lessonRepository->shouldReceive('update')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $service = new LessonService($lessonRepository, new LessonValidator());

        $dto = LessonServiceDTO::fromArray([
            'name' => 'Updated Name',
            'order' => 2,
        ]);

        $lessonUpdated = $service->update($dto, $lesson->id);
        $this->assertEquals($lesson->order, $lessonUpdated->order);
    }

    #[Test]
    public function it_does_not_reorder_when_new_order_is_null()
    {
        $lesson = Lesson::factory()->create(['order' => 2]);

        $lessonRepository = Mockery::mock(LessonRepositoryInterface::class);
        $lessonRepository->shouldReceive('getLessonById')
            ->once()
            ->andReturn($lesson);
        $lessonRepository->shouldNotReceive('syncOrderLessonsOnUpdate');
        $lessonRepository->shouldReceive('update')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonRepositoryInterface::class, $lessonRepository);

        $service = new LessonService($lessonRepository, new LessonValidator());

        $dto = LessonServiceDTO::fromArray([
            'name' => 'Updated Name',
        ]);

        $lessonUpdated = $service->update($dto, $lesson->id);
        $this->assertEquals($lesson->order, $lessonUpdated->order);
    }
}
