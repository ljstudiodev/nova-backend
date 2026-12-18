<?php

namespace Repository;

use App\DTO\Repository\Exam\ExamAttemptRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Repositories\Implementation\Exam\ExamAttemptRepository;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamAttemptRepositoryTest extends TestCase
{
    private ExamAttemptRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(ExamAttemptRepository::class);
    }

    #[Test]
    public function it_creates_exam_attempt()
    {
        $dto = ExamAttemptRepositoryDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'exam_id' => Exam::factory()->create()->id,
            'attempt_number' => 4,
            'score' => "2.5",
            'passed' => false,
            'answers' => [
                '1' => 'abc',
                '2' => '1',
                '3' => [1,4,2]
            ],
            'started_at' => '2026-01-28',
            'completed_at' => '2027-01-28',
        ]);

        $examAttempt = $this->repository->create($dto);

        $this->assertInstanceOf(ExamAttempt::class, $examAttempt);
        $this->assertEquals($dto->user_id, $examAttempt->user->id);
        $this->assertEquals($dto->exam_id, $examAttempt->exam->id);
        $this->assertEquals($dto->attempt_number, $examAttempt->attempt_number);
        $this->assertEquals($dto->score, $examAttempt->score);
        $this->assertEquals($dto->passed, $examAttempt->passed);
        $this->assertEquals($dto->answers, $examAttempt->answers);
        $this->assertEquals(\Carbon\Carbon::parse($dto->started_at), $examAttempt->started_at);
        $this->assertEquals(\Carbon\Carbon::parse($dto->completed_at), $examAttempt->completed_at);
        $this->assertDatabaseHas('exam_attempts', ['id' => $examAttempt->id]);
    }

    #[Test]
    public function it_gets_exam_attempts_by_one_user_id()
    {
        $user = User::factory()->create();
        ExamAttempt::factory()->create();
        ExamAttempt::factory()->create(['user_id' => $user->id]);
        ExamAttempt::factory()->create();

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'user_id' => $user->id,
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(1, $examAttempts->total());
        $this->assertCount(1, $examAttempts->items());
        $this->assertEquals($user->id, $examAttempts->first()->user->id);
    }

    #[Test]
    public function it_gets_exam_attempts_by_multiple_user_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        ExamAttempt::factory()->create(['user_id' => $user2->id]);
        ExamAttempt::factory()->create(['user_id' => $user1->id]);
        ExamAttempt::factory()->create();

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'user_id' => [$user1->id, $user2->id],
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(2, $examAttempts->total());
        $this->assertCount(2, $examAttempts->items());
        $this->assertEquals($user2->id, $examAttempts->first()->user->id);
        $this->assertEquals($user1->id, $examAttempts->last()->user->id);
    }

    #[Test]
    public function it_gets_exam_attempts_by_one_exam_id()
    {
        $exam = Exam::factory()->create();

        ExamAttempt::factory()->create(['exam_id' => $exam->id]);
        ExamAttempt::factory()->create();
        ExamAttempt::factory()->create();

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'exam_id' => $exam->id,
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(1, $examAttempts->total());
        $this->assertCount(1, $examAttempts->items());
        $this->assertEquals($exam->id, $examAttempts->first()->exam->id);
    }

    #[Test]
    public function it_gets_exam_attempts_by_multiple_exam_id()
    {
        $exam1 = Exam::factory()->create();
        $exam2 = Exam::factory()->create();

        ExamAttempt::factory()->create(['exam_id' => $exam1->id]);
        ExamAttempt::factory()->create(['exam_id' => $exam2->id]);
        ExamAttempt::factory()->create();

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'exam_id' => [$exam1->id, $exam2->id],
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(2, $examAttempts->total());
        $this->assertCount(2, $examAttempts->items());
        $this->assertEquals($exam1->id, $examAttempts->first()->exam->id);
        $this->assertEquals($exam2->id, $examAttempts->last()->exam->id);
    }

    #[Test]
    public function it_gets_exam_attempts_by_attempt_number_range()
    {
        $examAttempt1 = ExamAttempt::factory()->create(['attempt_number' => 8]);
        $examAttempt2 = ExamAttempt::factory()->create(['attempt_number' => 10]);
        ExamAttempt::factory()->create(['attempt_number' => 12]);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'attempt_number' => [7,11]
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(2, $examAttempts->total());
        $this->assertCount(2, $examAttempts->items());
        $this->assertEquals($examAttempt1->attempt_number, $examAttempts->first()->attempt_number);
        $this->assertEquals($examAttempt2->attempt_number, $examAttempts->last()->attempt_number);
    }

    #[Test]
    public function it_gets_exam_attempts_by_score_range()
    {
        $examAttempt1 = ExamAttempt::factory()->create(['score' => 8.5]);
        ExamAttempt::factory()->create(['score' => 6.5]);
        $examAttempt2 = ExamAttempt::factory()->create(['score' => 7.0]);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'score' => [7, 10]
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(2, $examAttempts->total());
        $this->assertCount(2, $examAttempts->items());
        $this->assertEquals($examAttempt1->score, $examAttempts->first()->score);
        $this->assertEquals($examAttempt2->score, $examAttempts->last()->score);
    }

    #[Test]
    public function it_gets_exam_attempts_by_passed()
    {
        $examAttempt = ExamAttempt::factory()->create(['passed' => true]);
        ExamAttempt::factory()->create(['passed' => false]);
        ExamAttempt::factory()->create(['passed' => false]);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'passed' => true,
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(1, $examAttempts->total());
        $this->assertCount(1, $examAttempts->items());
        $this->assertEquals($examAttempt->id, $examAttempts->first()->id);
    }

    #[Test]
    public function it_gets_exam_attempts_by_started_at_range()
    {
        $examAttempt1 = ExamAttempt::factory()->create(['started_at' => Carbon::parse('2026-01-28')->startOfDay()->format('Y-m-d H:i:s')]);
        $examAttempt2 = ExamAttempt::factory()->create(['started_at' => Carbon::parse('2026-01-28')->startOfWeek()->format('Y-m-d H:i:s')]);
        ExamAttempt::factory()->create(['started_at' => Carbon::parse('2026-01-28')->startOfMonth()->format('Y-m-d H:i:s')]);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'started_at' => ['2026-01-26', '2026-01-30']
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(2, $examAttempts->total());
        $this->assertCount(2, $examAttempts->items());
        $this->assertEquals($examAttempt1->started_at, $examAttempts->first()->started_at);
        $this->assertEquals($examAttempt2->started_at, $examAttempts->last()->started_at);
    }

    #[Test]
    public function it_gets_exam_attempts_by_completed_at_range()
    {
        $examAttempt1 = ExamAttempt::factory()->create(['completed_at' => Carbon::parse('2026-01-28')->startOfDay()->format('Y-m-d H:i:s')]);
        $examAttempt2 = ExamAttempt::factory()->create(['completed_at' => Carbon::parse('2026-01-28')->startOfWeek()->format('Y-m-d H:i:s')]);
        ExamAttempt::factory()->create(['completed_at' => Carbon::parse('2026-01-28')->startOfMonth()->format('Y-m-d H:i:s')]);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'completed_at' => ['2026-01-26', '2026-01-30']
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(2, $examAttempts->total());
        $this->assertCount(2, $examAttempts->items());
        $this->assertEquals($examAttempt1->completed_at, $examAttempts->first()->completed_at);
        $this->assertEquals($examAttempt2->completed_at, $examAttempts->last()->completed_at);
    }

    #[Test]
    public function it_gets_exam_attempts_by_created_at()
    {
        ExamAttempt::factory()->create(['created_at' => '2026-01-01']);
        $examAttempt1 = ExamAttempt::factory()->create(['created_at' => '2026-01-03']);
        $examAttempt2 = ExamAttempt::factory()->create(['created_at' => '2026-01-05']);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(2, $examAttempts->total());
        $this->assertCount(2, $examAttempts->items());
        $this->assertEquals($examAttempt1->id, $examAttempts->first()->id);
        $this->assertEquals($examAttempt2->id, $examAttempts->last()->id);
    }

    #[Test]
    public function it_gets_exam_attempts_by_updated_at()
    {
        ExamAttempt::factory()->create(['updated_at' => '2026-01-01']);
        $examAttempt1 = ExamAttempt::factory()->create(['updated_at' => '2026-01-03']);
        $examAttempt2 = ExamAttempt::factory()->create(['updated_at' => '2026-01-05']);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(2, $examAttempts->total());
        $this->assertCount(2, $examAttempts->items());
        $this->assertEquals($examAttempt1->id, $examAttempts->first()->id);
        $this->assertEquals($examAttempt2->id, $examAttempts->last()->id);
    }

    #[Test]
    public function it_gets_all_exam_attempts_when_no_filter_with_paginate_set()
    {
        ExamAttempt::factory()->count(10)->create();

        $dto = ExamAttemptRepositoryDTO::fromArray(['perPage' => 5]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(10, $examAttempts->total());
        $this->assertCount(5, $examAttempts->items());
    }

    #[Test]
    public function it_gets_all_exam_attempts_when_no_filter_with_no_paginate_set()
    {
        ExamAttempt::factory()->count(15)->create();

        $dto = ExamAttemptRepositoryDTO::fromArray([]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(15, $examAttempts->total());
        $this->assertCount(10, $examAttempts->items());
    }

    #[Test]
    public function it_gets_all_exam_attempts_when_perpage_is_all()
    {
        ExamAttempt::factory()->count(12)->create();

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getExamAttempts($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_exam_attempts_when_no_filter_with_order_column_and_order_direction_set()
    {
        $examAttempt1 = ExamAttempt::factory()->create(['score' => '8.5']);
        $examAttempt2 = ExamAttempt::factory()->create(['score' => '10.0']);
        $examAttempt3 = ExamAttempt::factory()->create(['score' => '6.5']);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'orderColumn' => 'score',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $examAttempts = $this->repository->getExamAttempts($dto);

        $this->assertEquals(3, $examAttempts->total());
        $this->assertCount(3, $examAttempts->items());
        $this->assertEquals($examAttempt2->score, $examAttempts[0]->score);
        $this->assertEquals($examAttempt1->score, $examAttempts[1]->score);
        $this->assertEquals($examAttempt3->score, $examAttempts[2]->score);
    }

    #[Test]
    public function it_gets_exam_attempt_by_id()
    {
        $examAttempt = ExamAttempt::factory()->create();

        $foundExamAttempt = $this->repository->getExamAttemptById($examAttempt->id);

        $this->assertNotNull($foundExamAttempt);
        $this->assertEquals($examAttempt->id, $foundExamAttempt->id);
    }

    #[Test]
    public function it_updates_exam_attempt()
    {
        $oldExamAttempt = ExamAttempt::factory()->create([
            'user_id' => User::factory()->create()->id,
            'exam_id' => Exam::factory()->create()->id,
            'attempt_number' => 4,
            'score' => "2.5",
            'passed' => false,
            'answers' => json_encode([
                '1' => 'abc',
                '2' => '1',
                '3' => [1,4,2]
            ]),
            'started_at' => '2026-01-28',
            'completed_at' => '2027-01-28',
        ]);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'user_id' => User::factory()->create()->id,
            'exam_id' => Exam::factory()->create()->id,
            'attempt_number' => 4,
            'score' => "8.0",
            'passed' => true,
            'answers' => json_encode([
                '1' => 'bca',
                '2' => '1',
                '3' => [1,5,3]
            ]),
            'started_at' => '2026-06-05',
            'completed_at' => '2027-05-01',
        ]);

        $updatedExamAttempt = $this->repository->update($dto, $oldExamAttempt);

        $this->assertInstanceOf(ExamAttempt::class, $updatedExamAttempt);
        $this->assertEquals($dto->user_id, $updatedExamAttempt->user->id);
        $this->assertEquals($dto->exam_id, $updatedExamAttempt->exam->id);
        $this->assertEquals($dto->attempt_number, $updatedExamAttempt->attempt_number);
        $this->assertEquals($dto->score, $updatedExamAttempt->score);
        $this->assertEquals($dto->passed, $updatedExamAttempt->passed);
        $this->assertEquals($dto->answers, $updatedExamAttempt->answers);
        $this->assertEquals(\Carbon\Carbon::parse($dto->started_at), $updatedExamAttempt->started_at);
        $this->assertEquals(\Carbon\Carbon::parse($dto->completed_at), $updatedExamAttempt->completed_at);
        $this->assertDatabaseHas('exam_attempts', ['id' => $updatedExamAttempt->id]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldUser = User::factory()->create();
        $newUser = User::factory()->create();

        $examAttempt = ExamAttempt::factory()->create([
            'user_id' => $oldUser,
        ]);

        $dto = ExamAttemptRepositoryDTO::fromArray([
            'user_id' => $newUser->id,
        ]);

        $updatedExam = $this->repository->update($dto, $examAttempt);

        $this->assertInstanceOf(ExamAttempt::class, $updatedExam);
        $this->assertEquals($dto->user_id, $updatedExam->user->id);
        $this->assertDatabaseHas('exam_attempts', ['user_id' => $dto->user_id]);
    }

    #[Test]
    public function it_deletes_exam_attempt()
    {
        $examAttempt = ExamAttempt::factory()->create();

        $this->repository->delete($examAttempt);

        $this->assertSoftDeleted('exam_attempts', ['id' => $examAttempt->id]);
    }
}
