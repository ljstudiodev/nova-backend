<?php

namespace Controller;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Enums\AchievementMetrics;
use App\Models\AchievementCriteria;
use App\Models\Course;
use App\Models\ExamQuestion;
use App\Models\Node;
use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use Illuminate\Support\Facades\Event;
use App\Enums\RoleNames;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Services\Contracts\Exam\ExamAttemptServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamAttemptControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_exam_attempt_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $exam_attempt_attempts = ExamAttempt::factory()->count(15)->create([
            'user_id' => User::factory()->create()->id,
            'exam_id' => Exam::factory()->create()->id,
        ]);

        $paginated = new LengthAwarePaginator($exam_attempt_attempts->take(10), 10,10,1);

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/exam-attempts/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'user',
                    'exam',
                    'attempt_number',
                    'score',
                    'passed',
                    'answers',
                    'started_at',
                    'completed_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $exam_attempt) {
            $this->assertIsInt($exam_attempt['id']);
            $this->assertIsArray($exam_attempt['user']);
            $this->assertIsArray($exam_attempt['exam']);
            $this->assertIsInt($exam_attempt['attempt_number']);
            $this->assertIsNumeric($exam_attempt['score']);
            $this->assertIsBool($exam_attempt['passed']);
            $this->assertIsString($exam_attempt['answers']);
            $this->assertIsString($exam_attempt['started_at']);
            $this->assertTrue(is_string($exam_attempt['completed_at']) || is_null($exam_attempt['completed_at']));
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $exam_attempt = ExamAttempt::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($exam_attempt->take(8), 10,8,1);

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->getJson('/api/exam-attempts/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_by_one_user_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();
        $exam_attemptFiltered = ExamAttempt::factory()->create(['user_id' => $userMock->id]);
        ExamAttempt::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_attemptFiltered], 10,8,1);

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->getJson("/api/exam-attempts/list?user_id=$userMock->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($exam_attemptFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_user_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();

        $exam_attempt1 = ExamAttempt::factory()->create(['user_id' => $userMock1->id]);
        $exam_attempt2 = ExamAttempt::factory()->create(['user_id' => $userMock2->id]);
        ExamAttempt::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_attempt1, $exam_attempt2], 10,8,1);

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->getJson("/api/exam-attempts/list?user_id[]=$userMock1->id&user_id[]=$userMock2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($exam_attempt1->user->id, $json[0]['user']['id']);
        $this->assertEquals($exam_attempt2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_by_user_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('list');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->getJson("/api/exam-attempts/list?user_id=$userMock->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The user id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_by_one_exam_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create(['max_attempts' => 100]);
        $exam_attemptFiltered = ExamAttempt::factory()->create(['exam_id' => $exam->id]);
        ExamAttempt::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_attemptFiltered], 10,8,1);

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->getJson("/api/exam-attempts/list?exam_id=$exam->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($exam_attemptFiltered->exam->id, $json[0]['exam']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_exam_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $exam1 = Exam::factory()->create();
        $exam2 = Exam::factory()->create();

        $exam_attempt1 = ExamAttempt::factory()->create(['exam_id' => $exam1->id]);
        $exam_attempt2 = ExamAttempt::factory()->create(['exam_id' => $exam2->id]);
        ExamAttempt::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_attempt1, $exam_attempt2], 10,8,1);

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->getJson("/api/exam-attempts/list?exam_id[]=$exam1->id&exam_id[]=$exam2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($exam_attempt1->exam->id, $json[0]['exam']['id']);
        $this->assertEquals($exam_attempt2->exam->id, $json[1]['exam']['id']);
    }

    #[Test]
    public function it_fails_filters_by_exam_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('list');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->getJson("/api/exam-attempts/list?exam_id=$exam->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The exam id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_exam_attempt_find_by_id()
    {
        $user = $this->authenticatedUser();
        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('show')
            ->once()
            ->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->getJson("/api/exam-attempts/{$exam_attempt->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'exam',
                'attempt_number',
                'score',
                'passed',
                'answers',
                'started_at',
                'completed_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['user']);
        $this->assertIsArray($json['exam']);
        $this->assertIsInt($json['attempt_number']);
        $this->assertIsNumeric($json['score']);
        $this->assertIsBool($json['passed']);
        $this->assertIsString($json['answers']);
        $this->assertIsString($json['started_at']);
        $this->assertTrue(is_string($json['completed_at']) || is_null($json['completed_at']));
    }

    #[Test]
    public function it_returns_404_for_non_existent_exam_attempt_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/exam-attempts/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_exam_attempt_and_returns_correct_structure()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('create')
            ->once()
            ->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->postJson('/api/exam-attempts/create', [
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'exam',
                'attempt_number',
                'score',
                'passed',
                'answers',
                'started_at',
                'completed_at',
            ]
        ]);
        $response->assertJsonFragment(['id' => $exam_attempt->id]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['user']);
        $this->assertIsArray($json['exam']);
        $this->assertIsInt($json['attempt_number']);
        $this->assertIsNumeric($json['score']);
        $this->assertIsBool($json['passed']);
        $this->assertIsString($json['answers']);
        $this->assertIsString($json['started_at']);
        $this->assertTrue(is_string($json['completed_at']) || is_null($json['completed_at']));
    }

    #[Test]
    public function it_ignores_body_user_id_and_uses_authenticated_user_create()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create(['max_attempts' => 100]);
        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attempt_service = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attempt_service->shouldReceive('create')
            ->once()
            ->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attempt_service);

        // user_id 99999 é ignorado — backend injeta Auth::id() para qualquer role
        $response = $this->actingAs($user)->postJson('/api/exam-attempts/create', [
            'user_id' => 99999,
            'exam_id' => $exam->id,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_validates_exam_not_exists_create()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('create');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->postJson('/api/exam-attempts/create', [
            'user_id' => $mockUser->id,
            'exam_id' => 999,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('exam_id'), $json['message']);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_create()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = [
            '' => 5,
            "2" => 6,
            'abc' => 'should be error'
        ];

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('create');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->postJson('/api/exam-attempts/create', [
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("The answers field must be a valid JSON string.", $json['message']);
    }

    /**
     * Fluxo real (sem service mockado, fila em sync): um Student matriculado responde certo uma prova de módulo
     * e devolve as conquistas que aparecem no GET /users/{id}, indexadas por id.
     *
     * @param array<int, array{0: AchievementMetrics, 1: int}> $criteria [métrica, meta]
     * @return array{0: array<int, array>, 1: array<int, int>} conquistas do usuário e ids criados
     */
    private function achievementsAfterAttempt(array $criteria, array $answer): array
    {
        config(['queue.default' => 'sync']);
        Event::fake([ActivityStoreEvent::class]);

        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();
        $student->courses()->attach($course->id);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $exam = Exam::factory()->create([
            'course_id' => null,
            'node_id' => $node->id,
            'is_active' => true,
            'max_attempts' => 3,
            'passing_score' => 50,
        ]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 80]);

        $ids = array_map(fn (array $criterion) => AchievementCriteria::factory()->create([
            'metric' => $criterion[0]->value,
            'target_value' => $criterion[1],
        ])->achievement_id, $criteria);

        $headers = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];

        $this->actingAs($student)->postJson('/api/exam-attempts/create', [
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => $answer]),
            'started_at' => now()->subMinutes(10)->toDateTimeString(),
            'completed_at' => now()->toDateTimeString(),
        ], $headers)->assertSuccessful();

        $response = $this->actingAs($student->fresh())->getJson("/api/users/{$student->id}", $headers);
        $response->assertOk();

        return [array_column($response->json('data.achievements'), null, 'id'), $ids];
    }

    #[Test]
    public function a_passed_attempt_grants_the_exam_achievements_to_the_student(): void
    {
        [$achievements, [$examsPassed, $minScore]] = $this->achievementsAfterAttempt([
            [AchievementMetrics::EXAMS_PASSED, 1],
            [AchievementMetrics::EXAM_MIN_SCORE, 80],
        ], [1]);

        foreach ([$examsPassed, $minScore] as $id) {
            $this->assertArrayHasKey($id, $achievements);
            $this->assertNotNull($achievements[$id]['earned_at']);
            $this->assertNull($achievements[$id]['seen_at']);
        }
    }

    #[Test]
    public function a_passed_attempt_below_the_target_score_does_not_grant_the_min_score_achievement(): void
    {
        [$achievements, [$examsPassed, $minScore]] = $this->achievementsAfterAttempt([
            [AchievementMetrics::EXAMS_PASSED, 1],
            [AchievementMetrics::EXAM_MIN_SCORE, 90],
        ], [1]);

        $this->assertArrayHasKey($examsPassed, $achievements);
        $this->assertArrayNotHasKey($minScore, $achievements);
    }

    #[Test]
    public function a_failed_attempt_grants_no_exam_achievement(): void
    {
        [$achievements] = $this->achievementsAfterAttempt([
            [AchievementMetrics::EXAMS_PASSED, 1],
            [AchievementMetrics::EXAM_MIN_SCORE, 1],
        ], [2]);

        $this->assertSame([], $achievements);
    }

    #[Test]
    public function it_updates_exam_attempt_and_returns_correct_structure()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('update')
            ->once()
            ->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/exam-attempts/$exam_attempt->id", [
            'user_id' => $mockUser->id,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'exam',
                'attempt_number',
                'score',
                'passed',
                'answers',
                'started_at',
                'completed_at',
            ]
        ]);
        $response->assertJsonFragment(['id' => $exam_attempt->id]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['user']);
        $this->assertIsArray($json['exam']);
        $this->assertIsInt($json['attempt_number']);
        $this->assertIsNumeric($json['score']);
        $this->assertIsBool($json['passed']);
        $this->assertIsString($json['answers']);
        $this->assertIsString($json['started_at']);
        $this->assertTrue(is_string($json['completed_at']) || is_null($json['completed_at']));
    }

    #[Test]
    public function it_fails_exam_attempt_exam_id_prohibited_exam_on_update()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('update');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->patchJson("/api/exam-attempts/$exam_attempt->id", [
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingFieldMessage('exam_id'), $json['message']);
    }

    #[Test]
    public function it_fails_exam_attempt_score_prohibited_exam_on_update()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('update');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->patchJson("/api/exam-attempts/$exam_attempt->id", [
            'user_id' => $mockUser->id,
            'score' => $exam_attempt->score,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingFieldMessage('score'), $json['message']);
    }

    #[Test]
    public function it_fails_exam_attempt_passed_prohibited_exam_on_update()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('update');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->patchJson("/api/exam-attempts/$exam_attempt->id", [
            'user_id' => $mockUser->id,
            'passed' => $exam_attempt->passed,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingFieldMessage('passed'), $json['message']);
    }

    #[Test]
    public function it_validates_user_not_exist_update()
    {
        $user = $this->authenticatedUser();
        User::factory()->create();
        Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('update');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->patchJson("/api/exam-attempts/$exam_attempt->id", [
            'user_id' => 999,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('user_id'), $json['message']);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_update()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = [
            '' => 5,
            "2" => 6,
            'abc' => 'should be error'
        ];

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldNotReceive('create');

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->patchJson("/api/exam-attempts/$exam_attempt->id", [
            'user_id' => $mockUser->id,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("The answers field must be a valid JSON string.", $json['message']);
    }

    #[Test]
    public function it_deletes_exam_attempt_and_returns_204()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_attemptservice = Mockery::mock(ExamAttemptServiceInterface::class);
        $exam_attempt_attemptservice->shouldReceive('delete')->once()->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptServiceInterface::class, $exam_attempt_attemptservice);

        $response = $this->actingAs($user)->deleteJson("/api/exam-attempts/{$exam_attempt->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_returns_404_when_exam_attempt_does_not_exist_on_delete(): void
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->deleteJson('/api/exam-attempts/99999', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_denies_delete_when_policy_forbids(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $examAttempt = ExamAttempt::factory()->create();

        $response = $this->actingAs($student)->deleteJson("/api/exam-attempts/{$examAttempt->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_forces_user_id_to_authenticated_student_id(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $service = Mockery::mock(ExamAttemptServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id == $student->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(ExamAttemptServiceInterface::class, $service);

        $response = $this->actingAs($student)->getJson('/api/exam-attempts/list?user_id=99999', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_user_id_for_non_student(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();

        $service = Mockery::mock(ExamAttemptServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($target) {
                return $dto->user_id == $target->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(ExamAttemptServiceInterface::class, $service);

        $response = $this->actingAs($admin)->getJson("/api/exam-attempts/list?user_id={$target->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/exam-attempts/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/exam-attempts/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/exam-attempts/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->patchJson("/api/exam-attempts/1", [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/exam-attempts/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_dispatches_activity_store_event_with_create_type_on_exam_attempt_create()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create(['max_attempts' => 100]);
        $exam_attempt = ExamAttempt::factory()->create();

        $service = Mockery::mock(ExamAttemptServiceInterface::class);
        $service->shouldReceive('create')->once()->andReturn($exam_attempt);
        $this->app->instance(ExamAttemptServiceInterface::class, $service);

        $this->actingAs($user)->postJson('/api/exam-attempts/create', [
            'exam_id' => $exam->id,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertSuccessful();

        Event::assertDispatchedTimes(ActivityStoreEvent::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) =>
            $event->dto->activity_type === ActivityTypes::CREATE->value
            && $event->dto->exam_attempt_id === $exam_attempt->id
            && $event->dto->user_progress_id === null
            && $event->dto->payment_id === null
            && $event->dto->ip_address === '127.0.0.1'
        );
    }

    #[Test]
    public function it_dispatches_activity_store_event_with_update_type_on_exam_attempt_update()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $exam_attempt = ExamAttempt::factory()->create();

        $service = Mockery::mock(ExamAttemptServiceInterface::class);
        $service->shouldReceive('update')->once()->andReturn($exam_attempt);
        $this->app->instance(ExamAttemptServiceInterface::class, $service);

        $this->actingAs($user)->patchJson("/api/exam-attempts/$exam_attempt->id", [
            'user_id' => User::factory()->create()->id,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertSuccessful();

        Event::assertDispatchedTimes(ActivityStoreEvent::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) =>
            $event->dto->activity_type === ActivityTypes::UPDATE->value
            && $event->dto->exam_attempt_id === $exam_attempt->id
            && $event->dto->user_progress_id === null
            && $event->dto->payment_id === null
        );
    }

    #[Test]
    public function it_dispatches_activity_store_event_with_delete_type_on_exam_attempt_delete()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $exam_attempt = ExamAttempt::factory()->create();

        $service = Mockery::mock(ExamAttemptServiceInterface::class);
        $service->shouldReceive('delete')->once()->andReturn($exam_attempt);
        $this->app->instance(ExamAttemptServiceInterface::class, $service);

        $this->actingAs($user)->deleteJson("/api/exam-attempts/{$exam_attempt->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(204);

        Event::assertDispatchedTimes(ActivityStoreEvent::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) =>
            $event->dto->activity_type === ActivityTypes::DELETE->value
            && $event->dto->exam_attempt_id === $exam_attempt->id
        );
    }

    #[Test]
    public function it_does_not_dispatch_activity_store_event_when_exam_attempt_delete_target_does_not_exist()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();

        $service = Mockery::mock(ExamAttemptServiceInterface::class);
        $service->shouldNotReceive('delete');
        $this->app->instance(ExamAttemptServiceInterface::class, $service);

        $this->actingAs($user)->deleteJson('/api/exam-attempts/99999', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(404);

        Event::assertNotDispatched(ActivityStoreEvent::class);
    }
}
