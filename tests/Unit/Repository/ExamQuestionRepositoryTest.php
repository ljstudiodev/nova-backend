<?php

namespace Repository;

use App\DTO\Repository\Exam\ExamQuestionRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\QuestionTypes;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Repositories\Implementation\Exam\ExamQuestionRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionRepositoryTest extends TestCase
{
    private ExamQuestionRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(ExamQuestionRepository::class);
    }

    #[Test]
    public function it_creates_exam_question()
    {
        $dto = ExamQuestionRepositoryDTO::fromArray([
            'exam_id' => Exam::factory()->create()->id,
            'question' => 'Questão 1',
            'question_type' => QuestionTypes::SIMPLE_CHOICE,
            'options' => [
                1 => 'Opção 1',
                2 => 'Opção 2',
                3 => 'Opção 3'
            ],
            'correct_answer' => 1,
            'score' => "2.5",
        ]);

        $examQuestion = $this->repository->create($dto);

        $this->assertInstanceOf(ExamQuestion::class, $examQuestion);
        $this->assertEquals($dto->exam_id, $examQuestion->exam->id);
        $this->assertEquals($dto->question, $examQuestion->question);
        $this->assertEquals($dto->question_type, $examQuestion->question_type);
        $this->assertEquals($dto->options, $examQuestion->options);
        $this->assertEquals($dto->correct_answer, $examQuestion->correct_answer);
        $this->assertEquals($dto->score, $examQuestion->score);
        $this->assertDatabaseHas('exam_questions', ['id' => $examQuestion->id]);
    }

    #[Test]
    public function it_gets_exam_questions_by_one_exam_id()
    {
        $exam = Exam::factory()->create();

        ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        ExamQuestion::factory()->create();
        ExamQuestion::factory()->create();

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'exam_id' => $exam->id,
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(1, $exam_questions->total());
        $this->assertCount(1, $exam_questions->items());
        $this->assertEquals($exam->id, $exam_questions->first()->exam->id);
    }

    #[Test]
    public function it_gets_exam_questions_by_multiple_exam_id()
    {
        $exam1 = Exam::factory()->create();
        $exam2 = Exam::factory()->create();

        ExamQuestion::factory()->create(['exam_id' => $exam1->id]);
        ExamQuestion::factory()->create(['exam_id' => $exam2->id]);
        ExamQuestion::factory()->create();

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'exam_id' => [$exam1->id, $exam2->id],
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(2, $exam_questions->total());
        $this->assertCount(2, $exam_questions->items());
        $this->assertEquals($exam1->id, $exam_questions->first()->exam->id);
        $this->assertEquals($exam2->id, $exam_questions->last()->exam->id);
    }

    #[Test]
    public function it_gets_exam_questions_by_score_range()
    {
        $examQuestion1 = ExamQuestion::factory()->create(['score' => 6]);
        $examQuestion2 = ExamQuestion::factory()->create(['score' => 8]);
        ExamQuestion::factory()->create(['score' => 10]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'score' => [5,9]
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(2, $exam_questions->total());
        $this->assertCount(2, $exam_questions->items());
        $this->assertEquals($examQuestion1->attempt_number, $exam_questions->first()->attempt_number);
        $this->assertEquals($examQuestion2->attempt_number, $exam_questions->last()->attempt_number);
    }

    #[Test]
    public function it_gets_exam_questions_by_question()
    {
        $examQuestion = ExamQuestion::factory()->create(['question' => 'Question Alpha']);
        ExamQuestion::factory()->create(['question' => 'Question Beta']);
        ExamQuestion::factory()->create(['question' => 'Question Gamma']);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'question' => 'Question Alpha',
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(1, $exam_questions->total());
        $this->assertCount(1, $exam_questions->items());
        $this->assertEquals($examQuestion->id, $exam_questions->first()->id);
    }

    #[Test]
    public function it_gets_exam_questions_by_question_type()
    {
        ExamQuestion::factory()->create(['question_type' => QuestionTypes::SIMPLE_CHOICE->value]);
        $examQuestion = ExamQuestion::factory()->create(['question_type' => QuestionTypes::MULTIPLE_CHOICE->value]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'question_type' => QuestionTypes::MULTIPLE_CHOICE,
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(1, $exam_questions->total());
        $this->assertCount(1, $exam_questions->items());
        $this->assertEquals($examQuestion->id, $exam_questions->first()->id);
    }

    #[Test]
    public function it_gets_exam_questions_by_options()
    {
        $options1 = [
            1 => 'opt 1',
            2 => 'opt 2'
        ];

        $options2 = [
            1 => 'option 1',
            2 => 'option 2'
        ];

        $examQuestion = ExamQuestion::factory()->create([
            'options' => $options1,
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value
        ]);
        ExamQuestion::factory()->create([
            'options' => $options2,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value
        ]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'options' => $options1,
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(1, $exam_questions->total());
        $this->assertCount(1, $exam_questions->items());
        $this->assertEquals($examQuestion->id, $exam_questions->first()->id);
    }

    #[Test]
    public function it_does_not_match_options_filter_with_a_different_subset_of_keys()
    {
        ExamQuestion::factory()->create([
            'options' => [
                1 => 'opt 1',
                2 => 'opt 2',
                3 => 'opt 3',
            ],
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value,
        ]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'options' => [1 => 'opt 1'],
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(0, $exam_questions->total());
    }

    #[Test]
    public function it_gets_exam_questions_by_correct_answers()
    {
        $correctAnswers1 = [1,2];

        $correctAnswers2 = 1;

        ExamQuestion::factory()->create([
            'correct_answer' => $correctAnswers1,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value
        ]);
        $examQuestion = ExamQuestion::factory()->create([
            'correct_answer' => $correctAnswers2,
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value
        ]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'correct_answer' => $correctAnswers2,
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(1, $exam_questions->total());
        $this->assertCount(1, $exam_questions->items());
        $this->assertEquals($examQuestion->id, $exam_questions->first()->id);
    }

    #[Test]
    public function it_gets_exam_questions_by_array_correct_answer()
    {
        $correctAnswers1 = [1, 2];
        $correctAnswers2 = 1;

        $examQuestion = ExamQuestion::factory()->create([
            'correct_answer' => $correctAnswers1,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value
        ]);
        ExamQuestion::factory()->create([
            'correct_answer' => $correctAnswers2,
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value
        ]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'correct_answer' => $correctAnswers1,
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(1, $exam_questions->total());
        $this->assertCount(1, $exam_questions->items());
        $this->assertEquals($examQuestion->id, $exam_questions->first()->id);
    }

    #[Test]
    public function it_gets_exam_questions_by_created_at()
    {
        ExamQuestion::factory()->create([
            'created_at' => '2026-01-01',
        ]);
        $examQuestion1 = ExamQuestion::factory()->create([
            'created_at' => '2026-01-03',
        ]);
        $examQuestion2 = ExamQuestion::factory()->create([
            'created_at' => '2026-01-05',
        ]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(2, $exam_questions->total());
        $this->assertCount(2, $exam_questions->items());
        $this->assertEquals($examQuestion1->id, $exam_questions->first()->id);
        $this->assertEquals($examQuestion2->id, $exam_questions->last()->id);
    }

    #[Test]
    public function it_gets_exam_questions_by_updated_at()
    {
        ExamQuestion::factory()->create([
            'updated_at' => '2026-01-01',
        ]);
        $examQuestion1 = ExamQuestion::factory()->create([
            'updated_at' => '2026-01-03',
        ]);
        $examQuestion2 = ExamQuestion::factory()->create([
            'updated_at' => '2026-01-05',
        ]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(2, $exam_questions->total());
        $this->assertCount(2, $exam_questions->items());
        $this->assertEquals($examQuestion1->id, $exam_questions->first()->id);
        $this->assertEquals($examQuestion2->id, $exam_questions->last()->id);
    }

    #[Test]
    public function it_gets_all_exam_questions_when_no_filter_with_paginate_set()
    {
        ExamQuestion::factory()->count(10)->create();

        $dto = ExamQuestionRepositoryDTO::fromArray(['perPage' => 5]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(10, $exam_questions->total());
        $this->assertCount(5, $exam_questions->items());
    }

    #[Test]
    public function it_gets_all_exam_questions_when_no_filter_with_no_paginate_set()
    {
        ExamQuestion::factory()->count(15)->create();

        $dto = ExamQuestionRepositoryDTO::fromArray([]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(15, $exam_questions->total());
        $this->assertCount(10, $exam_questions->items());
    }

    #[Test]
    public function it_gets_all_exam_questions_when_perpage_is_all()
    {
        ExamQuestion::factory()->count(12)->create();

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getExamQuestions($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_exam_questions_when_no_filter_with_order_column_and_order_direction_set()
    {
        $examQuestion1 = ExamQuestion::factory()->create(['score' => '8.5']);
        $examQuestion2 = ExamQuestion::factory()->create(['score' => '10.0']);
        $examQuestion3 = ExamQuestion::factory()->create(['score' => '6.5']);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'orderColumn' => 'score',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $exam_questions = $this->repository->getExamQuestions($dto);

        $this->assertEquals(3, $exam_questions->total());
        $this->assertCount(3, $exam_questions->items());
        $this->assertEquals($examQuestion2->score, $exam_questions[0]->score);
        $this->assertEquals($examQuestion1->score, $exam_questions[1]->score);
        $this->assertEquals($examQuestion3->score, $exam_questions[2]->score);
    }

    #[Test]
    public function it_gets_exam_question_by_id()
    {
        $examQuestion = ExamQuestion::factory()->create();

        $foundExamQuestion = $this->repository->getExamQuestionById($examQuestion->id);

        $this->assertNotNull($foundExamQuestion);
        $this->assertEquals($examQuestion->id, $foundExamQuestion->id);
    }

    #[Test]
    public function it_updates_exam_question()
    {
        $oldExamQuestion = ExamQuestion::factory()->create([
            'exam_id' => Exam::factory()->create()->id,
            'question' => 'Questão 10',
            'question_type' => QuestionTypes::MULTIPLE_CHOICE,
            'options' => [
                1 => 'Opção 1',
                2 => 'Opção 2',
                3 => 'Opção 3'
            ],
            'correct_answer' => [1, 2],
            'score' => "2.5",
        ]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'exam_id' => Exam::factory()->create()->id,
            'question' => 'Questão 1',
            'question_type' => QuestionTypes::SIMPLE_CHOICE,
            'options' => [
                1 => 'Opção 1',
                2 => 'Opção 2',
                3 => 'Opção 3'
            ],
            'correct_answer' => 1,
            'score' => "2.5",
        ]);

        $updatedExamQuestion = $this->repository->update($dto, $oldExamQuestion);

        $this->assertInstanceOf(ExamQuestion::class, $updatedExamQuestion);
        $this->assertEquals($dto->exam_id, $updatedExamQuestion->exam->id);
        $this->assertEquals($dto->question, $updatedExamQuestion->question);
        $this->assertEquals($dto->question_type, $updatedExamQuestion->question_type);
        $this->assertEquals($dto->options, $updatedExamQuestion->options);
        $this->assertEquals($dto->correct_answer, $updatedExamQuestion->correct_answer);
        $this->assertEquals($dto->score, $updatedExamQuestion->score);
        $this->assertDatabaseHas('exam_questions', ['id' => $updatedExamQuestion->id]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldExam = Exam::factory()->create();
        $newExam = Exam::factory()->create();

        $examQuestion = ExamQuestion::factory()->create([
            'exam_id' => $oldExam,
        ]);

        $dto = ExamQuestionRepositoryDTO::fromArray([
            'exam_id' => $newExam->id,
        ]);

        $updatedExam = $this->repository->update($dto, $examQuestion);

        $this->assertInstanceOf(ExamQuestion::class, $updatedExam);
        $this->assertEquals($dto->exam_id, $updatedExam->exam->id);
        $this->assertDatabaseHas('exam_questions', ['exam_id' => $dto->exam_id]);
    }

    #[Test]
    public function it_deletes_exam_question()
    {
        $examQuestion = ExamQuestion::factory()->create();

        $this->repository->delete($examQuestion);

        $this->assertSoftDeleted('exam_questions', ['id' => $examQuestion->id]);
    }
}
