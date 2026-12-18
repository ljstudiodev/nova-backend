<?php

namespace Service;

use App\Actions\Implementation\IsToCompleteCourseAction;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Enums\AchievementMetrics;
use App\Events\UserAchievementMetricCheckEvent;
use App\Events\UserCourseCompletedEvent;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Node;
use App\Models\User;
use App\Repositories\Contracts\Exam\ExamAttemptRepositoryInterface;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use App\Services\Implementation\Exam\ExamAttemptService;
use App\Validators\Exam\ExamAttemptValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamAttemptServiceTest extends TestCase
{
    private function examRepositoryReturning(Exam $exam)
    {
        $examRepository = Mockery::mock(ExamRepositoryInterface::class);
        $examRepository->shouldReceive('getExamById')
            ->andReturn($exam);
        return $examRepository;
    }

    #[Test]
    public function it_returns_correct_json_structure_for_exam_attempt_list_and_default_paginate_qtd()
    {
        $exam_attempt_attempts = ExamAttempt::factory()->count(15)->create([
            'user_id' => User::factory()->create()->id,
            'exam_id' => Exam::factory()->create()->id,
        ]);

        $paginated = new LengthAwarePaginator($exam_attempt_attempts->take(10), 10,10,1);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([]);
        $result = $examAttemptService->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $k => $exam_attempt) {
            $this->assertEquals($exam_attempt_attempts[$k]['id'], $exam_attempt['id']);
            $this->assertEquals($exam_attempt_attempts[$k]['user'], $exam_attempt['user']);
            $this->assertEquals($exam_attempt_attempts[$k]['exam'], $exam_attempt['exam']);
            $this->assertEquals($exam_attempt_attempts[$k]['attempt_number'], $exam_attempt['attempt_number']);
            $this->assertEquals($exam_attempt_attempts[$k]['score'], $exam_attempt['score']);
            $this->assertEquals($exam_attempt_attempts[$k]['passed'], $exam_attempt['passed']);
            $this->assertEquals($exam_attempt_attempts[$k]['answers'], $exam_attempt['answers']);
            $this->assertEquals($exam_attempt_attempts[$k]['started_at'], $exam_attempt['started_at']);
            $this->assertEquals($exam_attempt_attempts[$k]['completed_at'], $exam_attempt['completed_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $exam_attempt = ExamAttempt::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($exam_attempt->take(8), 10,8,1);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([]);
        $result = $examAttemptService->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_by_one_user_id_exam_attempts_list()
    {
        $userMock = User::factory()->create();
        $exam_attemptFiltered = ExamAttempt::factory()->create(['user_id' => $userMock->id]);
        ExamAttempt::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_attemptFiltered], 10,8,1);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => User::factory()->create()->id,
        ]);
        $result = $examAttemptService->list($dto);
        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($exam_attemptFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_user_id_exam_attempts_list()
    {
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();

        $exam_attempt1 = ExamAttempt::factory()->create(['user_id' => $userMock1->id]);
        $exam_attempt2 = ExamAttempt::factory()->create(['user_id' => $userMock2->id]);
        ExamAttempt::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_attempt1, $exam_attempt2], 10,8,1);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => [$userMock1->id, $userMock2->id],
        ]);
        $result = $examAttemptService->list($dto);
        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($exam_attempt1->user->id, $json[0]['user']['id']);
        $this->assertEquals($exam_attempt2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_by_user_id_exam_attempts_list()
    {
        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('getExamAttempts');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => [User::factory()->create()->name],
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user id must be an integer or an array of integers.');
        $examAttemptService->list($dto);
    }

    #[Test]
    public function it_filters_by_one_exam_id_exam_attempts_list()
    {
        $exam = Exam::factory()->create(['max_attempts' => 100]);
        $exam_attemptFiltered = ExamAttempt::factory()->create(['exam_id' => $exam->id]);
        ExamAttempt::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_attemptFiltered], 10,8,1);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => Exam::factory()->create()->id,
        ]);
        $result = $examAttemptService->list($dto);
        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($exam_attemptFiltered->exam->id, $json[0]['exam']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_exam_id_exam_attempts_list()
    {
        $exam1 = Exam::factory()->create();
        $exam2 = Exam::factory()->create();

        $exam_attempt1 = ExamAttempt::factory()->create(['exam_id' => $exam1->id]);
        $exam_attempt2 = ExamAttempt::factory()->create(['exam_id' => $exam2->id]);
        ExamAttempt::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_attempt1, $exam_attempt2], 10,8,1);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => [$exam1->id, $exam2->id],
        ]);

        $result = $examAttemptService->list($dto);
        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($exam_attempt1->exam->id, $json[0]['exam']['id']);
        $this->assertEquals($exam_attempt2->exam->id, $json[1]['exam']['id']);
    }

    #[Test]
    public function it_fails_filters_by_exam_id_exam_attempts_list()
    {
        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('getExamAttempts');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => [Exam::factory()->create()->name],
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The exam id must be an integer or an array of integers.');
        $examAttemptService->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_exam_attempt_find_by_id()
    {
        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttemptById')
            ->once()
            ->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $json = $examAttemptService->show($exam_attempt->id);
        $this->assertEquals($exam_attempt->id, $json->id);
        $this->assertEquals($exam_attempt->user, $json->user);
        $this->assertEquals($exam_attempt->exam, $json->exam);
        $this->assertEquals($exam_attempt->attempt_number, $json->attempt_number);
        $this->assertEquals($exam_attempt->score, $json->score);
        $this->assertEquals($exam_attempt->passed, $json->passed);
        $this->assertEquals($exam_attempt->answers, $json->answers);
        $this->assertEquals($exam_attempt->started_at, $json->started_at);
        $this->assertEquals($exam_attempt->completed_at, $json->completed_at);
    }

    #[Test]
    public function it_returns_404_for_non_existent_exam_attempt_find_by_id()
    {
        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttemptById')
            ->once()
            ->with(9999)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ModelNotFoundException::class);
        $examAttemptService->show(9999);

    }

    #[Test]
    public function it_creates_exam_attempt_and_returns_correct_structure()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100, 'course_id' => null, 'passing_score' => 0]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')
            ->once()
            ->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $json = $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
        $this->assertEquals($exam_attempt->id, $json->id);
        $this->assertEquals($exam_attempt->user, $json->user);
        $this->assertEquals($exam_attempt->exam, $json->exam);
        $this->assertEquals($exam_attempt->attempt_number, $json->attempt_number);
        $this->assertEquals($exam_attempt->score, $json->score);
        $this->assertEquals($exam_attempt->passed, $json->passed);
        $this->assertEquals($exam_attempt->answers, $json->answers);
        $this->assertEquals($exam_attempt->started_at, $json->started_at);
        $this->assertEquals($exam_attempt->completed_at, $json->completed_at);
    }

    #[Test]
    public function it_adds_last_attempt_number_when_computing_next_attempt_on_create()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100, 'course_id' => null, 'passing_score' => 0]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $lastAttempt = ExamAttempt::factory()->make(['exam_id' => $exam->id, 'attempt_number' => 2]);
        $created = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->andReturn(new Collection([$lastAttempt]));
        $exam_attempt_repository->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dtoRepository) => $dtoRepository->attempt_number === 3)
            ->andReturn($created);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        // 'attempt_number' => 1 replica o merge feito pelo controller antes de chegar no service.
        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'attempt_number' => 1,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $created->started_at,
            'completed_at' => $created->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
    }

    #[Test]
    public function it_scopes_the_last_attempt_number_lookup_by_user_id_on_create()
    {
        // O limite de tentativas é por usuário, não global do exame: a busca pela última
        // tentativa precisa ser filtrada por user_id, senão a numeração (e o limite) de um
        // usuário vazaria pra outro que nunca tentou esse exame.
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100, 'course_id' => null, 'passing_score' => 0]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $created = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')
            ->once()
            ->withArgs(fn ($dtoRepository) => $dtoRepository->user_id === $mockUser->id)
            ->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')
            ->once()
            ->andReturn($created);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $created->started_at,
            'completed_at' => $created->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
    }

    #[Test]
    public function it_does_not_mark_course_completed_when_max_attempts_reached_but_not_passed_on_create()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'max_attempts' => 3, 'passing_score' => 1000]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'attempt_number' => 1]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'attempt_number' => 2]);
        // Não persistido: representa apenas o retorno mockado do repositório (a 3ª tentativa, reprovada).
        $exam_attempt = ExamAttempt::factory()->make(['exam_id' => $exam->id, 'attempt_number' => 3]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')->once()->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));

        // Esgotar as tentativas reprovado não conclui o curso — só aprovação conclui.
        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }

    #[Test]
    public function it_marks_course_completed_when_passed_even_before_max_attempts_on_create()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'max_attempts' => 100, 'passing_score' => 0]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        // attempt_number bem abaixo do max_attempts: só passa por causa do "passed", não por esgotar tentativas.
        $exam_attempt = ExamAttempt::factory()->make(['exam_id' => $exam->id, 'attempt_number' => 1]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')->once()->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));

        Event::assertDispatched(UserCourseCompletedEvent::class);
    }

    #[Test]
    public function it_does_not_mark_course_completed_when_exam_belongs_to_a_node()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $node = Node::factory()->create();
        $exam = Exam::factory()->create(['course_id' => null, 'node_id' => $node->id, 'max_attempts' => 3, 'passing_score' => 0]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'attempt_number' => 1]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'attempt_number' => 2]);
        // Não persistido: representa apenas o retorno mockado do repositório (a 3ª tentativa, aprovada e no limite).
        $exam_attempt = ExamAttempt::factory()->make(['exam_id' => $exam->id, 'attempt_number' => 3]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')->once()->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));

        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }

    #[Test]
    public function it_does_not_mark_course_completed_when_attempt_number_is_below_max_attempts_and_not_passed()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'max_attempts' => 3, 'passing_score' => 1000]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        $exam_attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id, 'attempt_number' => 2]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')->once()->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));

        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }

    #[Test]
    public function it_computes_passed_true_when_answers_match_enough_correct_questions()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100, 'course_id' => null, 'passing_score' => 50]);
        $question1 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 30]);
        $question2 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [2], 'score' => 30]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dtoRepository) => $dtoRepository->passed === true)
            ->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => json_encode([
                $question1->id => [1],
                $question2->id => [2],
            ]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
    }

    #[Test]
    public function it_computes_passed_false_when_answers_do_not_meet_the_passing_score()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100, 'course_id' => null, 'passing_score' => 50]);
        $question1 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 30]);
        $question2 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [2], 'score' => 30]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dtoRepository) => $dtoRepository->passed === false)
            ->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => json_encode([
                // Só acerta a primeira questão (30 pontos), abaixo da nota de corte (50).
                $question1->id => [1],
                $question2->id => [1],
            ]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
    }

    #[Test]
    public function it_only_scores_an_answer_for_the_question_it_belongs_to()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100, 'course_id' => null, 'passing_score' => 1]);
        $question1 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 50]);
        $question2 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [2], 'score' => 50]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dtoRepository) => $dtoRepository->passed === false)
            ->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => json_encode([
                // O usuário respondeu [2] na questão 1 e [1] na questão 2: errou as duas,
                // mesmo que essas respostas batam com o gabarito de "alguma" questão.
                $question1->id => [2],
                $question2->id => [1],
            ]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
    }

    #[Test]
    public function it_validates_user_not_exist_create()
    {
        User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('create');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => 999,
            'exam_id' => $exam->id,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $examAttemptService->create($dto, null, null);
    }

    #[Test]
    public function it_validates_exam_not_exists_create()
    {
        $mockUser = User::factory()->create();

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('create');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => 999,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());
        $this->expectException(ValidationException::class);
        $examAttemptService->create($dto, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_index_create()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '' => 5,
            "2" => 6,
            '3' => 'should be error'
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('create');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O índice do json não é um inteiro válido.");
        $examAttemptService->create($dto, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_value_null_create()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '1' => 5,
            '2' => 6,
            '3' => null
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('create');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser null");
        $examAttemptService->create($dto, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_value_empty_string_create()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '1' => 5,
            '2' => 6,
            '3' => ''
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('create');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser uma string vazia");
        $examAttemptService->create($dto, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_value_empty_array_create()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '1' => 5,
            '2' => 6,
            '3' => []
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('create');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser um array vazio");
        $examAttemptService->create($dto, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_value_array_content_non_numeric_create()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '1' => 5,
            '2' => 6,
            '3' => ["1", 2, 'tree']
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('create');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json precisa ser um inteiro válido.");
        $examAttemptService->create($dto, null, null);
    }

    #[Test]
    public function it_validates_answers_question_index_must_belong_to_the_exam_create()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);
        $otherExam = Exam::factory()->create();
        $questionFromOtherExam = ExamQuestion::factory()->create(['exam_id' => $otherExam->id]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('create');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => json_encode([$questionFromOtherExam->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("does not belongs to this exam");
        $examAttemptService->create($dto, null, null);
    }

    #[Test]
    public function it_updates_exam_attempt_and_returns_correct_structure()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['course_id' => null, 'passing_score' => 0]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);

        $exam_attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttemptById')
            ->once()
            ->andReturn($exam_attempt);
        $exam_attempt_repository->shouldReceive('update')
            ->once()
            ->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $json = $examAttemptService->update($dto, $exam_attempt->id, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
        $this->assertEquals($exam_attempt->id, $json->id);
        $this->assertEquals($exam_attempt->user, $json->user);
        $this->assertEquals($exam_attempt->exam, $json->exam);
        $this->assertEquals($exam_attempt->attempt_number, $json->attempt_number);
        $this->assertEquals($exam_attempt->score, $json->score);
        $this->assertEquals($exam_attempt->passed, $json->passed);
        $this->assertEquals($exam_attempt->answers, $json->answers);
        $this->assertEquals($exam_attempt->started_at, $json->started_at);
        $this->assertEquals($exam_attempt->completed_at, $json->completed_at);
    }

    #[Test]
    public function it_marks_course_completed_when_max_attempts_reached_on_update()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'max_attempts' => 3, 'passing_score' => 0]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        // 'passed' => true fixo: o mock de update() devolve esse mesmo objeto, então é o valor que a
        // condição de disparo do evento vai enxergar (não o resultado do courseCompleteInExamAttempt da Action).
        $exam_attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id, 'attempt_number' => 3, 'passed' => true]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttemptById')->once()->andReturn($exam_attempt);
        $exam_attempt_repository->shouldReceive('update')->once()->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->update($dto, $exam_attempt->id, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));

        Event::assertDispatched(UserCourseCompletedEvent::class, function (UserCourseCompletedEvent $event) use ($exam_attempt, $course) {
            return $event->userId === $exam_attempt->user_id && $event->course_id === $course->id;
        });
    }

    #[Test]
    public function it_does_not_mark_course_completed_on_update_when_not_passed()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'max_attempts' => 3, 'passing_score' => 1000]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        // 'passed' => false fixo, pelo mesmo motivo do teste irmão acima (o mock de update() devolve o objeto como está).
        $exam_attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id, 'attempt_number' => 3, 'passed' => false]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttemptById')->once()->andReturn($exam_attempt);
        $exam_attempt_repository->shouldReceive('update')->once()->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->update($dto, $exam_attempt->id, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));

        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }

    #[Test]
    public function it_does_not_mark_course_completed_on_update_when_exam_belongs_to_a_node()
    {
        Event::fake([UserCourseCompletedEvent::class]);

        $node = Node::factory()->create();
        $exam = Exam::factory()->create(['course_id' => null, 'node_id' => $node->id, 'max_attempts' => 3, 'passing_score' => 0]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        $exam_attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id, 'attempt_number' => 3]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttemptById')->once()->andReturn($exam_attempt);
        $exam_attempt_repository->shouldReceive('update')->once()->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->update($dto, $exam_attempt->id, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));

        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }

    /**
     * Roda create() com o repository mockado. A nota de corte decide se a tentativa é aprovada;
     * o mock devolve a tentativa persistida com o score informado.
     */
    private function createAttempt(Exam $exam, int $passingScore, int $score): ExamAttempt
    {
        $exam->update(['passing_score' => $passingScore]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => $score]);
        $exam_attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id, 'score' => $score]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')->once()->andReturn($exam_attempt);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        return $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
    }

    private function assertExamAchievementChecksDispatchedOnce(ExamAttempt $exam_attempt): void
    {
        Event::assertDispatchedTimes(UserAchievementMetricCheckEvent::class, 2);
        Event::assertDispatched(UserAchievementMetricCheckEvent::class, fn (UserAchievementMetricCheckEvent $event) =>
            $event->metric === AchievementMetrics::EXAMS_PASSED
            && $event->user_id === $exam_attempt->user_id);
        Event::assertDispatched(UserAchievementMetricCheckEvent::class, fn (UserAchievementMetricCheckEvent $event) =>
            $event->metric === AchievementMetrics::EXAM_MIN_SCORE
            && $event->user_id === $exam_attempt->user_id
            && $event->score === $exam_attempt->score);
    }

    #[Test]
    public function it_dispatches_the_exam_achievement_checks_when_a_course_exam_is_passed_on_create()
    {
        Event::fake([UserAchievementMetricCheckEvent::class, UserCourseCompletedEvent::class]);
        $exam = Exam::factory()->create(['course_id' => Course::factory()->create()->id, 'node_id' => null, 'max_attempts' => 100]);

        $exam_attempt = $this->createAttempt($exam, passingScore: 50, score: 80);

        $this->assertExamAchievementChecksDispatchedOnce($exam_attempt);
        Event::assertDispatchedTimes(UserCourseCompletedEvent::class, 1);
    }

    #[Test]
    public function it_dispatches_the_exam_achievement_checks_when_a_node_exam_is_passed_on_create()
    {
        Event::fake([UserAchievementMetricCheckEvent::class, UserCourseCompletedEvent::class]);
        $exam = Exam::factory()->create(['course_id' => null, 'node_id' => Node::factory()->create()->id, 'max_attempts' => 100]);

        $exam_attempt = $this->createAttempt($exam, passingScore: 50, score: 80);

        $this->assertExamAchievementChecksDispatchedOnce($exam_attempt);
        Event::assertNotDispatched(UserCourseCompletedEvent::class);
    }

    #[Test]
    public function it_does_not_dispatch_exam_achievement_checks_when_not_passed_on_create()
    {
        Event::fake([UserAchievementMetricCheckEvent::class, UserCourseCompletedEvent::class]);
        $exam = Exam::factory()->create(['course_id' => null, 'node_id' => Node::factory()->create()->id, 'max_attempts' => 100]);

        $this->createAttempt($exam, passingScore: 100, score: 80);

        Event::assertNotDispatched(UserAchievementMetricCheckEvent::class);
    }

    #[Test]
    public function it_dispatches_each_exam_achievement_check_only_once_when_passed_on_update()
    {
        Event::fake([UserAchievementMetricCheckEvent::class]);

        $exam = Exam::factory()->create(['course_id' => null, 'node_id' => Node::factory()->create()->id, 'passing_score' => 50]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 80]);
        $exam_attempt = ExamAttempt::factory()->create(['exam_id' => $exam->id, 'score' => 80]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttemptById')->once()->andReturn($exam_attempt);
        $exam_attempt_repository->shouldReceive('update')->once()->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $exam_attempt->user_id,
            'answers' => json_encode([$question->id => [1]]),
        ]);
        $examAttemptService->update($dto, $exam_attempt->id, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));

        $this->assertExamAchievementChecksDispatchedOnce($exam_attempt);
    }

    #[Test]
    public function it_fails_exam_attempt_prohibited_exam_id()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('update');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'attempt_number' => $exam_attempt->attempt_number,
            'answers' => $exam_attempt->answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $this->expectException(ValidationException::class);
        $examAttemptService->update($dto, $exam_attempt->id, null, null);
    }

    #[Test]
    public function it_validates_user_not_exist_update()
    {
        User::factory()->create();

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('update');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => 999,
        ]);
        $this->expectException(ValidationException::class);
        $examAttemptService->update($dto, $exam_attempt->id, null, null);
    }

    #[Test]
    public function it_validates_exam_not_exists_update()
    {
        Exam::factory()->create(['id' => 99]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('update');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());
        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => 999,
        ]);
        $this->expectException(ValidationException::class);
        $examAttemptService->update($dto, $exam_attempt->id, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_index_update()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '' => 5,
            "2" => 6,
            '3' => 'should be error'
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('update');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O índice do json não é um inteiro válido.");
        $examAttemptService->update($dto, $exam_attempt->id, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_value_null_update()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '1' => 5,
            '2' => 6,
            '3' => null
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('update');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser null");
        $examAttemptService->update($dto, $exam_attempt->id, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_value_empty_string_update()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '1' => 5,
            '2' => 6,
            '3' => ''
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('update');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser uma string vazia");
        $examAttemptService->update($dto, $exam_attempt->id, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_value_empty_array_update()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '1' => 5,
            '2' => 6,
            '3' => []
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('update');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser um array vazio");
        $examAttemptService->update($dto, $exam_attempt->id, null, null);
    }

    #[Test]
    public function it_validates_answers_not_valid_json_value_array_content_non_numeric_update()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100]);

        $exam_attempt = ExamAttempt::factory()->create();

        $answers = json_encode([
            '1' => 5,
            '2' => 6,
            '3' => ["1", 2, 'tree']
        ]);

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldNotReceive('update');

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'answers' => $answers,
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json precisa ser um inteiro válido.");
        $examAttemptService->update($dto, $exam_attempt->id, null, null);
    }

    #[Test]
    public function it_deletes_exam_attempt_and_returns_204()
    {
        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('delete')->once();
        $exam_attempt_repository->shouldReceive('getExamAttemptById')
            ->once()
            ->andReturn($exam_attempt);

        $this->app->instance(ExamAttemptRepositoryInterface::class, $exam_attempt_repository);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());


        $examAttemptService->delete($exam_attempt->id);
    }

    #[Test]
    public function it_returns_the_deleted_exam_attempt()
    {
        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttemptById')
            ->once()
            ->with($exam_attempt->id)
            ->andReturn($exam_attempt);
        $exam_attempt_repository->shouldReceive('delete')->once()->with($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $this->assertSame($exam_attempt, $examAttemptService->delete($exam_attempt->id));
    }

    #[Test]
    public function it_scores_the_first_alternative_zero_as_a_correct_answer()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100, 'course_id' => null, 'passing_score' => 30]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [0], 'score' => 30]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dtoRepository) => $dtoRepository->passed === true && $dtoRepository->score === 30)
            ->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [0]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
    }

    #[Test]
    public function it_does_not_score_zero_as_correct_when_the_correct_answer_is_another_alternative()
    {
        $mockUser = User::factory()->create();
        $exam = Exam::factory()->create(['max_attempts' => 100, 'course_id' => null, 'passing_score' => 30]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 30]);

        $exam_attempt = ExamAttempt::factory()->create();

        $exam_attempt_repository = Mockery::mock(ExamAttemptRepositoryInterface::class);
        $exam_attempt_repository->shouldReceive('getExamAttempts')->once()->andReturn(new Collection([]));
        $exam_attempt_repository->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dtoRepository) => $dtoRepository->passed === false && $dtoRepository->score === 0)
            ->andReturn($exam_attempt);

        $examAttemptService = new ExamAttemptService($exam_attempt_repository, new ExamAttemptValidator());

        $dto = ExamAttemptServiceDTO::fromArray([
            'user_id' => $mockUser->id,
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [0]]),
            'started_at' => $exam_attempt->started_at,
            'completed_at' => $exam_attempt->completed_at,
        ]);

        $examAttemptService->create($dto, new IsToCompleteCourseAction(), $this->examRepositoryReturning($exam));
    }
}
