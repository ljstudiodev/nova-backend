<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Node;
use App\Models\User;
use App\Services\Contracts\Exam\ExamServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_exam_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $exams = Exam::factory()->count(15)->create([
            'created_by' => User::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'node_id' => Node::factory()->create()->id
        ]);

        $paginated = new LengthAwarePaginator($exams->take(10), 10,10,1);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson('/api/exams/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'name',
                    'description',
                    'created_by',
                    'node',
                    'course',
                    'examQuestion',
                    'examAttempts',
                    'duration_minutes',
                    'passing_score',
                    'max_attempts',
                    'is_active',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $exam) {
            $this->assertIsInt($exam['id']);
            $this->assertIsString($exam['name']);
            $this->assertIsString($exam['description']);
            $this->assertIsArray($exam['created_by']);
            $this->assertIsArray($exam['node']);
            $this->assertIsArray($exam['course']);
            $this->assertIsArray($exam['examQuestion']);
            $this->assertIsArray($exam['examAttempts']);
            $this->assertIsInt($exam['duration_minutes']);
            $this->assertIsNumeric($exam['passing_score']);
            $this->assertIsInt($exam['max_attempts']);
            $this->assertIsBool($exam['is_active']);
            $this->assertIsString($exam['created_at']);
            $this->assertIsString($exam['updated_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($exam->take(8), 10,8,1);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson('/api/exams/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_by_one_created_by_exams_list()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();
        $examFiltered = Exam::factory()->create(['created_by' => $userMock->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$examFiltered], 10,8,1);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?created_by=$userMock->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($examFiltered->createdBy->id, $json[0]['created_by']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_created_by_exams_list()
    {
        $user = $this->authenticatedUser();
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();

        $exam1 = Exam::factory()->create(['created_by' => $userMock1->id]);
        $exam2 = Exam::factory()->create(['created_by' => $userMock2->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$exam1, $exam2], 10,8,1);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?created_by[]=$userMock1->id&created_by[]=$userMock2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($exam1->createdBy->id, $json[0]['created_by']['id']);
        $this->assertEquals($exam2->createdBy->id, $json[1]['created_by']['id']);
    }

    #[Test]
    public function it_fails_filters_by_created_by_exams_list()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('list');

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?created_by=$userMock->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The created by must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_by_one_node_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create();
        $examFiltered = Exam::factory()->create(['node_id' => $node->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$examFiltered], 10,8,1);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?node_id=$node->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($examFiltered->node->id, $json[0]['node']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_node_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $node1 = Node::factory()->create();
        $node2 = Node::factory()->create();

        $exam1 = Exam::factory()->create(['node_id' => $node1->id]);
        $exam2 = Exam::factory()->create(['node_id' => $node2->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$exam1, $exam2], 10,8,1);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?node_id[]=$node1->id&node_id[]=$node2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($exam1->node->id, $json[0]['node']['id']);
        $this->assertEquals($exam2->node->id, $json[1]['node']['id']);
    }

    #[Test]
    public function it_fails_filters_by_node_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('list');

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?node_id=$node->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The node id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_by_one_course_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $examFiltered = Exam::factory()->create(['course_id' => $course->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$examFiltered], 10,8,1);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?course_id=$course->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($examFiltered->course->id, $json[0]['course']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_course_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $exam1 = Exam::factory()->create(['course_id' => $course1->id]);
        $exam2 = Exam::factory()->create(['course_id' => $course2->id]);
        Exam::factory()->create();

        $paginated = new LengthAwarePaginator([$exam1, $exam2], 10,8,1);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?course_id[]=$course1->id&course_id[]=$course2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($exam1->course->id, $json[0]['course']['id']);
        $this->assertEquals($exam2->course->id, $json[1]['course']['id']);
    }

    #[Test]
    public function it_fails_filters_by_course_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('list');

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/list?course_id=$course->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The course id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_exam_find_by_id()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create([
            'course_id' => Course::factory()->create()->id
        ]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('show')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/{$exam->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'name',
                'description',
                'created_by',
                'node',
                'course',
                'duration_minutes',
                'passing_score',
                'max_attempts',
                'is_active',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['description']);
        $this->assertIsArray($json['created_by']);
        $this->assertNull($json['node']);
        $this->assertIsArray($json['course']);
        $this->assertIsInt($json['duration_minutes']);
        $this->assertIsNumeric($json['passing_score']);
        $this->assertIsInt($json['max_attempts']);
        $this->assertIsBool($json['is_active']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_returns_exam_questions_in_show_exam()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create([
            'course_id' => Course::factory()->create()->id
        ]);
        $examQuestion = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('show')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->getJson("/api/exams/{$exam->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json['examQuestion']);
        $this->assertCount(1, $json['examQuestion']);

        $questionJson = $json['examQuestion'][0];
        $this->assertEquals($examQuestion->id, $questionJson['id']);
        $this->assertEquals($exam->id, $questionJson['exam_id']);
        $this->assertEquals($examQuestion->question, $questionJson['question']);
        $this->assertArrayHasKey('question_type', $questionJson);
        $this->assertArrayHasKey('options', $questionJson);
        $this->assertArrayHasKey('correct_answer', $questionJson);
        $this->assertArrayHasKey('score', $questionJson);
        $this->assertArrayHasKey('created_at', $questionJson);
        $this->assertArrayHasKey('updated_at', $questionJson);
    }

    #[Test]
    public function it_returns_404_for_non_existent_exam_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/exams/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_node_exam_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $node = Node::factory()->create();

        $exam = Exam::factory()->create([
            'name' => 'Old Nane',
            'node_id' => Node::factory()->create()
        ]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('create')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->postJson('/api/exams/create', [
            'name' => 'new name',
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => $node->id,
            'course_id' => null,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => $exam->name]);
        $response->assertJsonStructure([
            'data' => [
                'name',
                'description',
                'created_by',
                'node',
                'course',
                'duration_minutes',
                'passing_score',
                'max_attempts',
                'is_active',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['description']);
        $this->assertIsArray($json['created_by']);
        $this->assertIsArray($json['node']);
        $this->assertNull($json['course']);
        $this->assertIsInt($json['duration_minutes']);
        $this->assertIsNumeric($json['passing_score']);
        $this->assertIsInt($json['max_attempts']);
        $this->assertIsBool($json['is_active']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_creates_course_exam_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $course = Course::factory()->create();

        $exam = Exam::factory()->create([
            'course_id' => Course::factory()->create()->id
        ]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('create')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->postJson('/api/exams/create', [
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => null,
            'course_id' => $course->id,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => $exam->name]);
        $response->assertJsonStructure([
            'data' => [
                'name',
                'description',
                'created_by',
                'node',
                'course',
                'duration_minutes',
                'passing_score',
                'max_attempts',
                'is_active',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['description']);
        $this->assertIsArray($json['created_by']);
        $this->assertNull($json['node']);
        $this->assertIsArray($json['course']);
        $this->assertIsInt($json['duration_minutes']);
        $this->assertIsNumeric($json['passing_score']);
        $this->assertIsInt($json['max_attempts']);
        $this->assertIsBool($json['is_active']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_overrides_invalid_created_by_with_authenticated_user_on_create()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $exam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($user) {
                return $dto->created_by === $user->id;
            })
            ->andReturn($exam);

        $this->app->instance(ExamServiceInterface::class, $examService);

        // created_by inexistente é ignorado — prepareForValidation sempre sobrescreve com Auth::id()
        $response = $this->actingAs($user)->postJson('/api/exams/create', [
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => 998,
            'node_id' => null,
            'course_id' => $course->id,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_validates_course_not_exists_create()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        Course::factory()->create(['id' => 99]);

        $exam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('create');

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->postJson('/api/exams/create', [
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => null,
            'course_id' => 999,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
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
    public function it_validates_node_not_exists_create()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        Node::factory()->create(['id' => 99]);

        $exam = Exam::factory()->create([
            'course_id' => Course::factory()->create()->id
        ]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('create');

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->postJson('/api/exams/create', [
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => 999,
            'course_id' => null,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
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
    public function it_validates_name_and_course_id_not_unique_create()
    {
        $user = $this->authenticatedUser();

        $course = Course::factory()->create();
        $examName = 'New Exam';

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('create');
        Exam::factory()->create([
            'course_id' => $course->id,
            'name' => $examName
        ]);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->postJson('/api/exams/create', [
            'name' => $examName,
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => $course->id,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_node_id_and_course_id_missing_create()
    {
        $user = $this->authenticatedUser();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('create');
        Exam::factory()->create();

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->postJson('/api/exams/create', [
            'name' => 'random',
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => null,
            'course_id' => null,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The node id field is required when course id is not present. (and 1 more error)']);
    }

    #[Test]
    public function it_updates_exam_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $exam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('update')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->patchJson("/api/exams/$exam->id", [
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => $exam->name]);
        $response->assertJsonStructure([
            'data' => [
                'name',
                'description',
                'created_by',
                'node',
                'course',
                'duration_minutes',
                'passing_score',
                'max_attempts',
                'is_active',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['description']);
        $this->assertIsArray($json['created_by']);
        $this->assertNull($json['node']);
        $this->assertNull($json['course']);
        $this->assertIsInt($json['duration_minutes']);
        $this->assertIsNumeric($json['passing_score']);
        $this->assertIsInt($json['max_attempts']);
        $this->assertIsBool($json['is_active']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_validates_user_not_exist_update()
    {
        $user = $this->authenticatedUser();
        User::factory()->create(['id' => 999]);

        $exam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('update');

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->patchJson("/api/exams/$exam->id", [
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => 998,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('created_by'), $json['message']);
    }

    #[Test]
    public function it_validates_course_not_exists_update()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        Course::factory()->create(['id' => 99]);

        $exam = Exam::factory()->create([
            'course_id' => Course::factory()->create()->id
        ]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('update');

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->patchJson("/api/exams/$exam->id", [
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'course_id' => 999,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingFieldMessage('course_id'), $json['message']);
    }

    #[Test]
    public function it_validates_node_not_exists_update()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        Node::factory()->create(['id' => 99]);

        $exam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('update');

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->patchJson("/api/exams/$exam->id", [
            'name' => $exam->name,
            'description' => 'Random description',
            'created_by' => $mockUser->id,
            'node_id' => 999,
            'duration_minutes' => $exam->duration_minutes,
            'passing_score' => $exam->passing_score,
            'max_attempts' => $exam->max_attempts,
            'is_active' => $exam->is_active,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingFieldMessage('node_id'), $json['message']);
    }

    #[Test]
    public function it_validates_name_and_course_id_not_unique_update()
    {
        $user = $this->authenticatedUser();

        $course = Course::factory()->create();
        $examName = 'New Exam';

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('update');
        Exam::factory()->create([
            'course_id' => $course->id,
            'name' => $examName
        ]);
        $exam = Exam::factory()->create();

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->patchJson("/api/exams/$exam->id", [
            'name' => $examName,
            'description' => 'Random description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => $course->id,
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_ignores_validates_name_and_course_id_not_unique_update()
    {
        $user = $this->authenticatedUser();

        $course = Course::factory()->create();
        $examName = 'New Exam';

        $exam = Exam::factory()->create([
            'course_id' => $course->id,
            'name' => $examName
        ]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('update')
            ->once()
            ->andReturn($exam);

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->patchJson("/api/exams/$exam->id", [
            'name' => $examName,
            'description' => 'Random description',
            'duration_minutes' => 10,
            'passing_score' => '6.5',
            'max_attempts' => 3,
            'is_active' => false,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment([
            'name' => $examName,
        ]);
    }

    #[Test]
    public function it_deletes_exam_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('delete')->once();

        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($user)->deleteJson("/api/exams/{$exam->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_forces_created_by_to_trainer_own_id_on_create(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($trainer) {
                return $dto->created_by === $trainer->id;
            })
            ->andReturn($exam);
        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($trainer)->postJson('/api/exams/create', [
            'name'             => 'Trainer Exam',
            'description'      => 'Some description',
            'created_by'       => 9999,
            'course_id'        => $course->id,
            'node_id'          => null,
            'duration_minutes' => 30,
            'passing_score'    => 7.0,
            'max_attempts'     => 2,
            'is_active'        => true,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_created_by_to_authenticated_user_for_non_trainer_on_create(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $otherUser = User::factory()->create();
        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($admin) {
                return $dto->created_by === $admin->id;
            })
            ->andReturn($exam);
        $this->app->instance(ExamServiceInterface::class, $examService);

        // Admin tenta setar created_by de outro usuário, mas prepareForValidation sempre sobrescreve com Auth::id()
        $response = $this->actingAs($admin)->postJson('/api/exams/create', [
            'name'             => 'Admin Exam',
            'description'      => 'Some description',
            'created_by'       => $otherUser->id,
            'course_id'        => $course->id,
            'node_id'          => null,
            'duration_minutes' => 30,
            'passing_score'    => 7.0,
            'max_attempts'     => 2,
            'is_active'        => true,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_created_by_to_trainer_own_id_on_list(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $ownExam = Exam::factory()->create(['created_by' => $trainer->id]);
        $otherExam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($trainer) {
                return $dto->created_by === $trainer->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($trainer)->getJson("/api/exams/list?created_by[]={$otherExam->created_by}&perPage=10", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_created_by_for_non_trainer_on_list(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();
        Exam::factory()->create(['created_by' => $targetUser->id]);

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->created_by === $targetUser->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($admin)->getJson("/api/exams/list?created_by={$targetUser->id}&perPage=10", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_denies_update_when_role_has_no_permission(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $exam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('update');
        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($student)->patchJson("/api/exams/{$exam->id}", [
            'name'             => 'Updated',
            'description'      => 'desc',
            'created_by'       => $student->id,
            'node_id'          => null,
            'course_id'        => $exam->course_id,
            'duration_minutes' => 30,
            'passing_score'    => 7.0,
            'max_attempts'     => 2,
            'is_active'        => true,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_denies_delete_when_role_has_no_permission(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $exam = Exam::factory()->create();

        $examService = Mockery::mock(ExamServiceInterface::class);
        $examService->shouldNotReceive('delete');
        $this->app->instance(ExamServiceInterface::class, $examService);

        $response = $this->actingAs($student)->deleteJson("/api/exams/{$exam->id}", [], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/exams/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/exams/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/exams/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->patchJson("/api/exams/1", [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/exams/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    private const SHOW_HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private function enrolledStudent(Course $course): User
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $student->courses()->attach($course->id);

        return $student;
    }

    #[Test]
    public function it_shows_the_exam_to_an_enrolled_student_without_the_correct_answer(): void
    {
        $course = Course::factory()->create();
        $student = $this->enrolledStudent($course);
        $exam = Exam::factory()->create(['course_id' => $course->id, 'is_active' => true]);
        ExamQuestion::factory()->count(2)->create(['exam_id' => $exam->id]);

        $response = $this->actingAs($student)->getJson("/api/exams/{$exam->id}", self::SHOW_HEADERS);

        $response->assertStatus(200);
        $questions = $response->json('data.examQuestion');
        $this->assertCount(2, $questions);
        foreach ($questions as $question) {
            $this->assertArrayNotHasKey('correct_answer', $question);
            $this->assertArrayHasKey('question', $question);
            $this->assertArrayHasKey('options', $question);
        }
    }

    #[Test]
    public function it_shows_a_node_exam_to_a_student_enrolled_in_the_course_of_the_node(): void
    {
        $node = Node::factory()->create();
        $student = $this->enrolledStudent($node->course);
        $exam = Exam::factory()->create(['node_id' => $node->id, 'is_active' => true]);

        $this->actingAs($student)
            ->getJson("/api/exams/{$exam->id}", self::SHOW_HEADERS)
            ->assertStatus(200)
            ->assertJsonPath('data.id', $exam->id);
    }

    #[Test]
    public function it_only_returns_the_attempts_of_the_student_in_the_exam_show(): void
    {
        $course = Course::factory()->create();
        $student = $this->enrolledStudent($course);
        $exam = Exam::factory()->create(['course_id' => $course->id, 'is_active' => true]);
        $own = ExamAttempt::factory()->create([
            'exam_id' => $exam->id, 'user_id' => $student->id, 'attempt_number' => 1,
        ]);
        ExamAttempt::factory()->create([
            'exam_id' => $exam->id, 'user_id' => User::factory()->create()->id, 'attempt_number' => 2,
        ]);

        $response = $this->actingAs($student)->getJson("/api/exams/{$exam->id}", self::SHOW_HEADERS);

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data.examAttempts'));
        $this->assertSame($own->id, $response->json('data.examAttempts.0.id'));
    }

    #[Test]
    public function it_denies_exam_show_to_a_student_not_enrolled_in_the_course(): void
    {
        $student = $this->enrolledStudent(Course::factory()->create());
        $exam = Exam::factory()->create([
            'course_id' => Course::factory()->create()->id,
            'is_active' => true,
        ]);

        $this->actingAs($student)
            ->getJson("/api/exams/{$exam->id}", self::SHOW_HEADERS)
            ->assertStatus(403);
    }

    #[Test]
    public function it_denies_exam_show_to_an_enrolled_student_when_the_exam_is_inactive(): void
    {
        $course = Course::factory()->create();
        $student = $this->enrolledStudent($course);
        $exam = Exam::factory()->create(['course_id' => $course->id, 'is_active' => false]);

        $this->actingAs($student)
            ->getJson("/api/exams/{$exam->id}", self::SHOW_HEADERS)
            ->assertStatus(403);
    }

    #[Test]
    public function it_keeps_the_exam_list_and_the_question_list_closed_to_student(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $this->actingAs($student)->getJson('/api/exams/list', self::SHOW_HEADERS)->assertStatus(403);
        $this->actingAs($student)->getJson('/api/exam-questions/list', self::SHOW_HEADERS)->assertStatus(403);
    }

    #[Test]
    public function it_still_returns_the_correct_answer_in_the_exam_show_for_trainer_and_admin(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $exam = Exam::factory()->create([
            'created_by' => $trainer->id,
            'course_id' => Course::factory()->create()->id,
        ]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        foreach ([$trainer, $this->authenticatedUser(RoleNames::ADMIN->value)] as $user) {
            $response = $this->actingAs($user)->getJson("/api/exams/{$exam->id}", self::SHOW_HEADERS);

            $response->assertStatus(200);
            $this->assertEquals($question->correct_answer, $response->json('data.examQuestion.0.correct_answer'));
        }
    }
}
