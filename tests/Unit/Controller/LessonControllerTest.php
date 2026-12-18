<?php

namespace Controller;

use App\Enums\Storages;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Node;
use App\Models\Training;
use App\Services\Contracts\LessonServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_lesson_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $dependency = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $course = Course::factory()->create([
            'course_dependency_id' => $dependency->id,
            'training_id' => $training->id,
        ]);
        $node = Node::factory()->create([
            'course_id' => $course->id
        ]);
        $lesson = Lesson::factory()->count(15)->sequence(fn ($sequence) => [
            'node_id' => $node->id,
            'video_path' => fake()->url() . '?v=' . $sequence->index,
            'thumbnail_path' => '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/lessons/1/thumbnail_' . $sequence->index . '.png',
        ])->create()->each(function (Lesson $lesson) {
            LessonAttachment::factory()->create([
                'lesson_id' => $lesson->id
            ]);
        });

        $paginated = new LengthAwarePaginator($lesson->take(10), 10,10,1);

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->getJson('/api/lessons/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'node',
                    'video_path',
                    'thumbnail_path',
                    'attachments',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $lesson) {
            $this->assertIsInt($lesson['id']);
            $this->assertIsString($lesson['name']);
            $this->assertIsString($lesson['video_path']);
            $this->assertIsString($lesson['thumbnail_path']);
            $this->assertIsArray($lesson['attachments']);
            $this->assertIsArray($lesson['node']);

            foreach ($lesson['attachments'] as $attachment) {
                $this->assertArrayHasKey('id', $attachment);
                $this->assertArrayHasKey('lesson_id', $attachment);
                $this->assertArrayHasKey('name', $attachment);
                $this->assertArrayHasKey('file_path', $attachment);
                $this->assertArrayHasKey('created_at', $attachment);
            }

            $this->assertArrayHasKey('id', $lesson['node']);
            $this->assertArrayHasKey('name', $lesson['node']);
            $this->assertArrayHasKey('order', $lesson['node']);
            $this->assertArrayHasKey('created_at', $lesson['node']);
            $this->assertArrayHasKey('updated_at', $lesson['node']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $lesson = Lesson::factory()->count(10)->create();

        $paginated = new LengthAwarePaginator($lesson->take(8), 10,8,1);

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->getJson('/api/lessons/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_lessons_by_one_node_id()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create();
        $lessonFiltered = Lesson::factory()->create(['node_id' => $node->id]);
        Lesson::factory()->create();

        $paginated = new LengthAwarePaginator([$lessonFiltered], 10,8,1);

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->getJson("/api/lessons/list?node_id=$node->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($lessonFiltered->node->id, $json[0]['node']['id']);
    }

    #[Test]
    public function it_filters_lessons_by_multiple_node_id()
    {
        $user = $this->authenticatedUser();
        $node1 = Node::factory()->create();
        $node2 = Node::factory()->create();
        $lesson1 = Lesson::factory()->create(['node_id' => $node1->id]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node2->id]);
        Lesson::factory()->create();

        $paginated = new LengthAwarePaginator([$lesson1, $lesson2], 10,8,1);

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->getJson("/api/lessons/list?node_id[]=$node1->id&node_id[]=$node2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($lesson1->node->id, $json[0]['node']['id']);
        $this->assertEquals($lesson2->node->id, $json[1]['node']['id']);
    }

    #[Test]
    public function it_fails_filters_lessons_by_node_id()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create();
        Lesson::factory()->create();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldNotReceive('list');

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->getJson("/api/lessons/list?node_id=$node->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The node id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_lesson_find_by_id()
    {
        $user = $this->authenticatedUser();
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $dependency = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $course = Course::factory()->create([
            'course_dependency_id' => $dependency->id,
            'training_id' => $training->id,
        ]);
        $node = Node::factory()->create([
            'course_id' => $course->id
        ]);
        $lesson = Lesson::factory()->create([
            'node_id' => $node->id,
            'video_path' => fake()->url(),
            'thumbnail_path' => '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/lessons/1/thumbnail_2026-01-01-10-00-00.png',
        ]);

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('show')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->getJson("/api/lessons/{$lesson->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['video_path']);
        $this->assertIsString($json['thumbnail_path']);
        $this->assertIsArray($json['attachments']);
        $this->assertIsArray($json['node']);

        foreach ($json['attachments'] as $attachment) {
            $this->assertArrayHasKey('id', $attachment);
            $this->assertArrayHasKey('lesson_id', $attachment);
            $this->assertArrayHasKey('name', $attachment);
            $this->assertArrayHasKey('file_path', $attachment);
            $this->assertArrayHasKey('created_at', $attachment);
        }

        $this->assertArrayHasKey('id', $json['node']);
        $this->assertArrayHasKey('name', $json['node']);
        $this->assertArrayHasKey('order', $json['node']);
        $this->assertArrayHasKey('created_at', $json['node']);
        $this->assertArrayHasKey('updated_at', $json['node']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_lesson_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/lessons/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_lesson_and_returns_correct_structure()
    {
        Storage::fake(Storages::PUBLIC->value);

        $user = $this->authenticatedUser();
        $node = Node::factory()->create();
        $videoPath = 'http://mock.test.com/video/' . uniqid();
        $thumbnailPath = '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/lessons/1/thumbnail_' . uniqid() . '.png';
        $lesson = Lesson::factory()->make([
            'id' => 1,
            'name' => 'New Lesson',
            'node_id' => $node->id,
            'video_path' => $videoPath,
            'thumbnail_path' => $thumbnailPath,
        ]);
        $lesson->setRelation('node', $node);

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('create')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson('/api/lessons/create', [
            'name' => 'New Lesson',
            'node_id' => $node->id,
            'video_path' => $videoPath,
            'thumbnail_path' => $thumbnailPath,
            'attachments' => [
                UploadedFile::fake()->create('file1.pdf', 200),
                UploadedFile::fake()->create('file2.pdf', 200),
                UploadedFile::fake()->create('file3.pdf', 200),
            ],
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
                'node',
                'video_path',
                'thumbnail_path',
                'attachments',
            ]
        ]);
        $response->assertJsonFragment(['name' => 'New Lesson']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['video_path']);
        $this->assertIsString($json['thumbnail_path']);
        $this->assertIsArray($json['node']);
    }

    #[Test]
    public function it_validates_required_fields()
    {
        $user = $this->authenticatedUser();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldNotReceive('create');

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson('/api/lessons/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_node_not_exists_create()
    {
        Node::factory()->create(['id' => 1]);
        $user = $this->authenticatedUser();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldNotReceive('create');

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson('/api/lessons/create', [
            'name' => 'New Lesson',
            'node_id' => 2,
            'video_path' => 'http://mock.test.com/video',
            'thumbnail_path' => 'http://mock.test.com/thumbnail',
            'attachments' => [
                UploadedFile::fake()->create('file1.pdf', 200),
                UploadedFile::fake()->create('file2.pdf', 200),
                UploadedFile::fake()->create('file3.pdf', 200),
            ],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('node_id'), $json['message']);
    }

    #[Test]
    public function it_validates_create_with_video_path_without_attachments()
    {
        $node = Node::factory()->create(['id' => 1]);
        $videoPath = 'http://mock.test.com/video/' . uniqid();
        $thumbnailPath = '/blobServices/default/containers/' . config('filesystems.disks.azure_public.container') . '/blobs/lessons/1/thumbnail_' . uniqid() . '.png';
        $lesson = Lesson::factory()->make([
            'id' => 1,
            'name' => 'New Lesson',
            'node_id' => $node->id,
            'video_path' => $videoPath,
            'thumbnail_path' => $thumbnailPath
        ]);
        $lesson->setRelation('node', $node);

        $user = $this->authenticatedUser();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('create')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson('/api/lessons/create', [
            'name' => 'New Lesson',
            'node_id' => $node->id,
            'video_path' => $videoPath,
            'thumbnail_path' => $thumbnailPath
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
                'node',
                'video_path',
                'thumbnail_path',
                'attachments',
            ]
        ]);
        $response->assertJsonFragment(['name' => 'New Lesson']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['video_path']);
        $this->assertIsString($json['thumbnail_path']);
        $this->assertIsArray($json['node']);
    }

    #[Test]
    public function it_validates_create_with_attachments_without_video_path()
    {
        $node = Node::factory()->create(['id' => 1]);
        $lesson = Lesson::factory()->create([
            'name' => 'New Lesson',
            'node_id' => $node->id,
            'video_path' => null,
        ]);

        $user = $this->authenticatedUser();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('create')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson('/api/lessons/create', [
            'name' => 'New Lesson',
            'node_id' => $node->id,
            'attachments' => [
                UploadedFile::fake()->create('file1.pdf', 200),
                UploadedFile::fake()->create('file2.pdf', 200),
                UploadedFile::fake()->create('file3.pdf', 200),
            ],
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
                'node',
                'video_path',
                'attachments',
            ]
        ]);
        $response->assertJsonFragment(['name' => 'New Lesson']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertNull($json['video_path']);
        $this->assertIsArray($json['attachments']);
        $this->assertIsArray($json['node']);
    }

    #[Test]
    public function it_validates_create_without_thumbnail()
    {
        $node = Node::factory()->create(['id' => 1]);
        $lesson = Lesson::factory()->create([
            'name' => 'New Lesson',
            'node_id' => $node->id,
            'video_path' => null,
            'thumbnail_path' => null,
        ]);

        $user = $this->authenticatedUser();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('create')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson('/api/lessons/create', [
            'name' => 'New Lesson',
            'node_id' => $node->id,
            'attachments' => [
                UploadedFile::fake()->create('file1.pdf', 200),
                UploadedFile::fake()->create('file2.pdf', 200),
                UploadedFile::fake()->create('file3.pdf', 200),
            ],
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
                'node',
                'video_path',
                'thumbnail_path',
                'attachments',
            ]
        ]);
        $response->assertJsonFragment(['name' => 'New Lesson']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertNull($json['video_path']);
        $this->assertNull($json['thumbnail_path']);
        $this->assertIsArray($json['attachments']);
        $this->assertIsArray($json['node']);
    }

    #[Test]
    public function it_updates_lessons_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create(['id' => 1]);
        $lesson = Lesson::factory()->create([
            'name' => 'Lesson Old',
        ]);
        $lesson->name = 'Lesson Updated';

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('update')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson("/api/lessons/{$lesson->id}", [
            'name' => 'Lesson Updated',
            'node_id' => $node->id,
            'video_path' => 'http://mock.test.com/video',
            'attachments' => [
                'path/to/azure/blob/1',
                'path/to/azure/blob/2',
                'path/to/azure/blob/3'
            ],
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
                'node',
                'video_path',
                'attachments',
            ]
        ]);
        $response->assertJsonFragment(['name' => 'Lesson Updated']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Lesson Updated', $json['name']);
    }

    #[Test]
    public function it_validates_node_not_exists_update()
    {
        $node = Node::factory()->create(['id' => 1]);
        $lesson = Lesson::factory()->create([
            'id' => 1,
            'node_id' => $node->id,
        ]);
        $user = $this->authenticatedUser();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldNotReceive('update');

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson("/api/lessons/{$lesson->id}", [
            'node_id' => 2
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('node_id'), $json['message']);
    }

    #[Test]
    public function it_validates_update_with_video_path_without_attachments()
    {
        $node = Node::factory()->create(['id' => 1]);
        $lesson = Lesson::factory()->create([
            'node_id' => $node->id,
            'name' => 'Lesson Updated'
        ]);
        $user = $this->authenticatedUser();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('update')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson("/api/lessons/{$lesson->id}", [
            'name' => 'Lesson Updated',
            'node_id' => $node->id,
            'attachments' => [
                'path/to/azure/blob/1',
                'path/to/azure/blob/2',
                'path/to/azure/blob/3'
            ],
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
                'node',
                'video_path',
                'attachments',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['attachments']);
        foreach ($json['attachments'] as $key => $attachment) {
            $this->assertEquals("file$key.pdf", $attachment['name']);
        }
    }

    #[Test]
    public function it_validates_update_with_attachments_without_video_path()
    {
        $node = Node::factory()->create(['id' => 1]);
        $lesson = Lesson::factory()->create([
            'name' => 'Lesson Old',
            'node_id' => $node->id,
        ]);

        $lesson->setRelation('attachments', collect([
            new LessonAttachment(['name' => 'file0.pdf']),
            new LessonAttachment(['name' => 'file1.pdf']),
            new LessonAttachment(['name' => 'file2.pdf']),
        ]));

        $user = $this->authenticatedUser();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('update')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson("/api/lessons/{$lesson->id}", [
            'name' => 'Lesson Updated',
            'node_id' => $node->id,
            'attachments' => [
                'path/to/azure/blob/1',
                'path/to/azure/blob/2',
                'path/to/azure/blob/3'
            ],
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
                'node',
                'video_path',
                'attachments',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['attachments']);
        foreach ($json['attachments'] as $key => $attachment) {
            $this->assertEquals("file$key.pdf", $attachment['name']);
        }
    }

    #[Test]
    public function it_ignores_it_own_video_path_and_updates()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create(['id' => 1]);
        $lesson = Lesson::factory()->create([
            'name' => 'Lesson Old',
            'video_path' => 'http://mock.test.com/old-video',
        ]);
        $lesson->name = 'Lesson Updated';

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('update')
            ->once()
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->postJson("/api/lessons/{$lesson->id}", [
            'name' => 'Lesson Updated',
            'node_id' => $node->id,
            'video_path' => 'http://mock.test.com/old-video',
            'attachments' => [
                'path/to/azure/blob/1',
                'path/to/azure/blob/2',
                'path/to/azure/blob/3'
            ],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['video_path' => 'http://mock.test.com/old-video']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('http://mock.test.com/old-video', $json['video_path']);
    }


    #[Test]
    public function it_deletes_lesson_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('delete')->once();

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $response = $this->actingAs($user)->deleteJson("/api/lessons/{$lesson->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/lessons/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/lessons/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/lessons/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/lessons/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_ignores_video_and_thumbnail_paths_sent_by_the_client_on_lesson_update()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create();
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $lessonService = Mockery::mock(LessonServiceInterface::class);
        $lessonService->shouldReceive('update')
            ->once()
            ->with(Mockery::on(function ($dto) {
                $data = $dto->toArray();
                return !array_key_exists('video_path', $data) && !array_key_exists('thumbnail_path', $data);
            }), $lesson->id)
            ->andReturn($lesson);

        $this->app->instance(LessonServiceInterface::class, $lessonService);

        $this->actingAs($user)->postJson("/api/lessons/{$lesson->id}", [
            'name' => 'Lesson Updated',
            'node_id' => $node->id,
            'video_path' => '/blobServices/default/containers/x/blobs/lessons/999/video_2026.mp4',
            'thumbnail_path' => '/blobServices/default/containers/y/blobs/lessons/999/thumbnail_2026.png',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertSuccessful();
    }
}
