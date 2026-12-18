<?php

namespace Service;

use App\DTO\Service\Exam\ExamServiceDTO;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Node;
use App\Models\User;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use App\Services\Implementation\Exam\ExamService;
use App\Validators\Exam\ExamValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_exam_list_and_default_paginate_qtd()
    {
        $exams = Exam::factory()->count(15)->create([
            'created_by' => User::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'node_id' => Node::factory()->create()->id
        ]);

        $paginated = new LengthAwarePaginator($exams->take(10), 10,10,1);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExams')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([]);

        $result = $examService->list($dto);
        $items = $result->items();
        $this->assertIsArray($items);
        $this->assertCount(10, $items);
        foreach ($items as $k => $item) {
            $this->assertEquals($exams[$k]->id, $item['id']);
            $this->assertEquals($exams[$k]->name, $item['name']);
            $this->assertEquals($exams[$k]->description, $item['description']);
            $this->assertEquals($exams[$k]->created_by, $item['created_by']);
            $this->assertEquals($exams[$k]->node->id, $item['node']['id']);
            $this->assertEquals($exams[$k]->course->id, $item['course']['id']);
            $this->assertEquals($exams[$k]->duration_minutes, $item['duration_minutes']);
            $this->assertEquals($exams[$k]->passing_score, $item['passing_score']);
            $this->assertEquals($exams[$k]->max_attempts, $item['max_attempts']);
            $this->assertEquals($exams[$k]->is_active, $item['is_active']);
            $this->assertEquals($exams[$k]->created_at, $item['created_at']);
            $this->assertEquals($exams[$k]->updated_at, $item['updated_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $exam = Exam::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($exam->take(8), 10,8,1);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExams')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $result = $examService->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_by_one_created_by_exams_list()
    {
        $userMock = User::factory()->create();
        $examFiltered = Exam::factory()->create(['created_by' => $userMock->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$examFiltered], 10,8,1);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExams')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());

        $dto = ExamServiceDTO::fromArray([
            'created_by' => $userMock->id,
        ]);

        $result = $examService->list($dto);
        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($examFiltered->createdBy->id, $json[0]['created_by']);
    }

    #[Test]
    public function it_filters_by_multiple_created_by_exams_list()
    {
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();

        $exam1 = Exam::factory()->create(['created_by' => $userMock1->id]);
        $exam2 = Exam::factory()->create(['created_by' => $userMock2->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$exam1, $exam2], 10,8,1);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExams')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([
            'created_by' => [$userMock1->id, $userMock2->id]
        ]);

        $result = $examService->list($dto);
        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($exam1->createdBy->id, $json[0]['created_by']);
        $this->assertEquals($exam2->createdBy->id, $json[1]['created_by']);
    }

    #[Test]
    public function it_fails_filters_by_created_by_exams_list()
    {
        $userMock = User::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('list');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([
            'created_by' => [$userMock->name]
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The created by must be an integer or an array of integers.');
        $examService->list($dto);
    }

    #[Test]
    public function it_filters_by_one_node_id_exams_list()
    {
        $node = Node::factory()->create();
        $examFiltered = Exam::factory()->create(['node_id' => $node->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$examFiltered], 10,8,1);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExams')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([
            'node_id' => $node->id,
        ]);
        $result = $examService->list($dto);
        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($examFiltered->node->id, $json[0]['node_id']);
    }

    #[Test]
    public function it_filters_by_multiple_node_id_exams_list()
    {
        $node1 = Node::factory()->create();
        $node2 = Node::factory()->create();

        $exam1 = Exam::factory()->create(['node_id' => $node1->id]);
        $exam2 = Exam::factory()->create(['node_id' => $node2->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$exam1, $exam2], 10,8,1);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExams')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([
            'node_id' => [$node1->id, $node2->id],
        ]);

        $result = $examService->list($dto);
        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($exam1->node->id, $json[0]['node_id']);
        $this->assertEquals($exam2->node->id, $json[1]['node_id']);
    }

    #[Test]
    public function it_fails_filters_by_node_id_exams_list()
    {
        $node = Node::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('getExams');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([
            'node_id' => [$node->name]
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The node id must be an integer or an array of integers.');
        $examService->list($dto);
    }

    #[Test]
    public function it_filters_by_one_course_id_exams_list()
    {
        $course = Course::factory()->create();
        $examFiltered = Exam::factory()->create(['course_id' => $course->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$examFiltered], 10,8,1);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExams')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([
            'course_id' => $course->id,
        ]);

        $result = $examService->list($dto);
        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($examFiltered->course->id, $json[0]['course_id']);
    }

    #[Test]
    public function it_filters_by_multiple_course_id_exams_list()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $exam1 = Exam::factory()->create(['course_id' => $course1->id]);
        $exam2 = Exam::factory()->create(['course_id' => $course2->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$exam1, $exam2], 10,8,1);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExams')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([
            'course_id' => [$course1->id, $course2->id],
        ]);

        $result = $examService->list($dto);
        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($exam1->course->id, $json[0]['course_id']);
        $this->assertEquals($exam2->course->id, $json[1]['course_id']);
    }

    #[Test]
    public function it_fails_filters_by_course_id_exams_list()
    {
        $course = Course::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('getExams');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());
        $dto = ExamServiceDTO::fromArray([
            'course_id' => [$course->name]
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The course id must be an integer or an array of integers.');
        $examService->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_exam_find_by_id()
    {
        $exam = Exam::factory()->create([
            'course_id' => Course::factory()->create()
        ]);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExamById')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());

        $result = $examService->show($exam->id);

        $this->assertEquals($exam->id, $result->id);
        $this->assertEquals($exam->name, $result->name);
        $this->assertEquals($exam->description, $result->description);
        $this->assertEquals($exam->created_by, $result->created_by);
        $this->assertNull($result->node_id);
        $this->assertEquals($exam->course->id, $result->course_id);
        $this->assertEquals($exam->duration_minutes, $result->duration_minutes);
        $this->assertEquals($exam->passing_score, $result->passing_score);
        $this->assertEquals($exam->max_attempts, $result->max_attempts);
        $this->assertEquals($exam->is_active, $result->is_active);
        $this->assertEquals($exam->created_at, $result->created_at);
        $this->assertEquals($exam->updated_at, $result->updated_at);
    }

    #[Test]
    public function it_returns_404_for_non_existent_exam_find_by_id()
    {
        $randomId = random_int(10000, 99999);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExamById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());

        $this->expectException(ModelNotFoundException::class);
        $examService->show($randomId);
    }

    #[Test]
    public function it_creates_node_exam_and_returns_correct_structure()
    {
        $mockUser = User::factory()->create();
        $node = Node::factory()->create();

        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('create')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => 'new exam',
            'description' => $exam->description,
            'created_by' => $mockUser->id,
            'node_id' => $node->id,
            'course_id' => null,
            'duration_minutes' => 60,
            'passing_score' => 6.5,
            'max_attempts' => 5,
            'is_active' => true,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $result = $examService->create($dto);

        $this->assertEquals($exam->name, $result->name);
        $this->assertEquals($exam->description, $result->description);
        $this->assertEquals($exam->created_by, $result->created_by);
        $this->assertEquals($exam->node_id, $result->node_id);
        $this->assertEquals($exam->course_id, $result->course_id);
        $this->assertEquals($exam->duration_minutes, $result->duration_minutes);
        $this->assertEquals($exam->passing_score, $result->passing_score);
        $this->assertEquals($exam->max_attempts, $result->max_attempts);
        $this->assertEquals($exam->is_active, $result->is_active);
    }

    #[Test]
    public function it_creates_course_exam_and_returns_correct_structure()
    {
        $mockUser = User::factory()->create();
        $course = Course::factory()->create();

        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('create')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => 'new exam',
            'description' => $exam->description,
            'created_by' => $mockUser->id,
            'node_id' => null,
            'course_id' => $course->id,
            'duration_minutes' => 60,
            'passing_score' => 6.5,
            'max_attempts' => 5,
            'is_active' => true,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $result = $examService->create($dto);

        $this->assertEquals($exam->name, $result->name);
        $this->assertEquals($exam->description, $result->description);
        $this->assertEquals($exam->created_by, $result->created_by);
        $this->assertEquals($exam->node_id, $result->node_id);
        $this->assertEquals($exam->course_id, $result->course_id);
        $this->assertEquals($exam->duration_minutes, $result->duration_minutes);
        $this->assertEquals($exam->passing_score, $result->passing_score);
        $this->assertEquals($exam->max_attempts, $result->max_attempts);
        $this->assertEquals($exam->is_active, $result->is_active);
    }

    #[Test]
    public function it_validates_user_not_exist_create()
    {
        User::factory()->create(['id' => 999]);
        $node = Node::factory()->create();
        $course = Course::factory()->create();

        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('create');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => 998,
            'node_id' => $node->id,
            'course_id' => $course->id,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->create($dto);
    }

    #[Test]
    public function it_validates_course_not_exists_create()
    {
        $mockUser = User::factory()->create();
        $node = Node::factory()->create();
        Course::factory()->create(['id' => 99]);

        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('create');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => $node->id,
            'course_id' => 999,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());

        $this->expectException(ValidationException::class);
        $examService->create($dto);
    }

    #[Test]
    public function it_validates_node_not_exists_create()
    {
        $mockUser = User::factory()->create();
        Node::factory()->create(['id' => 99]);
        $course = Course::factory()->create(['id' => 99]);

        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('create');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => 999,
            'course_id' => $course->id,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->create($dto);
    }

    #[Test]
    public function it_validates_name_and_course_id_not_unique_create()
    {
        $course = Course::factory()->create();
        $examName = 'New Exam';

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('create');
        Exam::factory()->create([
            'course_id' => $course->id,
            'name' => $examName
        ]);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $examName,
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => $course->id,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->create($dto);
    }

    #[Test]
    public function it_validates_node_id_and_course_id_missing_create()
    {
        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('create');
        Exam::factory()->create();

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => 'random',
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => null,
            'course_id' => null,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->create($dto);
    }

    #[Test]
    public function it_fails_when_node_id_and_course_id_is_sent_create()
    {
        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('create');
        Exam::factory()->create();

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => 'random',
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => 1,
            'course_id' => 1,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->create($dto);
    }

    #[Test]
    public function it_fails_when_node_id_is_sent_update()
    {
        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('update');
        $exam = Exam::factory()->create();

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => 'random',
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => 1,
            'course_id' => null,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->update($dto, $exam->id);
    }

    #[Test]
    public function it_fails_when_course_id_is_sent_update()
    {
        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('update');
        $exam = Exam::factory()->create();

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => 'random',
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => null,
            'course_id' => 1,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->update($dto, $exam->id);
    }

    #[Test]
    public function it_updates_exam_and_returns_correct_structure()
    {
        $mockUser = User::factory()->create();
        $course = Course::factory()->create();

        $exam = Exam::factory()->create([
            'course_id' => $course->id,
            'node_id' => null,
            'created_by' => $mockUser->id,
            'duration_minutes' => 60,
            'passing_score' => 65,
            'max_attempts' => 5,
            'is_active' => true,
        ]);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExamById')
            ->once()
            ->andReturn($exam);
        $examRepository->shouldReceive('update')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $exam->name,
            'description' => $exam->description,
            'created_by' => $mockUser->id,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $result = $examService->update($dto, $exam->id);
        $this->assertEquals($dto->name, $result->name);
        $this->assertEquals($dto->description, $result->description);
        $this->assertEquals($dto->created_by, $result->created_by);
        $this->assertNull($dto->node_id);
        $this->assertNull($dto->course_id);
        $this->assertEquals($dto->duration_minutes, $result->duration_minutes);
        $this->assertEquals($dto->passing_score, $result->passing_score);
        $this->assertEquals($dto->max_attempts, $result->max_attempts);
        $this->assertEquals($dto->is_active, $result->is_active);
    }

    #[Test]
    public function it_validates_user_not_exist_update()
    {
        User::factory()->create(['id' => 999]);
        $node = Node::factory()->create();
        $course = Course::factory()->create();

        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('update');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => 998,
            'node_id' => $node->id,
            'course_id' => $course->id,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->update($dto, $exam->id);
    }

    #[Test]
    public function it_validates_course_not_exists_update()
    {
        $mockUser = User::factory()->create();
        $node = Node::factory()->create();
        Course::factory()->create(['id' => 99]);

        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('update');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => $node->id,
            'course_id' => 999,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->update($dto, $exam->id);
    }

    #[Test]
    public function it_validates_node_not_exists_update()
    {
        $mockUser = User::factory()->create();
        Node::factory()->create(['id' => 99]);
        $course = Course::factory()->create(['id' => 99]);

        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('update');

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => 999,
            'course_id' => $course->id,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->update($dto, $exam->id);
    }

    #[Test]
    public function it_validates_name_and_course_id_not_unique_update()
    {
        $course = Course::factory()->create();
        $examName = 'New Exam';

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldNotReceive('update');
        Exam::factory()->create([
            'course_id' => $course->id,
            'name' => $examName
        ]);
        $exam = Exam::factory()->create();

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $examName,
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => null,
            'course_id' => $course->id,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $this->expectException(ValidationException::class);
        $examService->update($dto, $exam->id);
    }

    #[Test]
    public function it_ignores_validates_name_and_course_id_not_unique_update()
    {

        $course = Course::factory()->create();
        $examName = 'New Exam';

        $exam = Exam::factory()->create([
            'course_id' => $course->id,
            'name' => $examName
        ]);

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExamById')
            ->once()
            ->andReturn($exam);
        $examRepository->shouldReceive('update')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $dto = ExamServiceDTO::fromArray([
            'name' => $examName,
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ]);

        $examService = new ExamService($examRepository, new ExamValidator());
        $result = $examService->update($dto, $exam->id);
        $this->assertEquals($result->name, $dto->name);
    }

    #[Test]
    public function it_deletes_exam_and_returns_204()
    {
        $exam = Exam::factory()->create();

        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExamById')
            ->once()
            ->andReturn($exam);
        $examRepository->shouldReceive('delete')->once();

        $this->app->instance(ExamRepositoryInterface::class, $examRepository);

        $examService = new ExamService($examRepository, new ExamValidator());


        $examService->delete($exam->id);
    }
}
