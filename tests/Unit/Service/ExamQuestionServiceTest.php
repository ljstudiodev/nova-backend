<?php

namespace Service;

use App\DTO\Service\Exam\ExamQuestionServiceDTO;
use App\Enums\QuestionTypes;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Repositories\Contracts\Exam\ExamQuestionRepositoryInterface;
use App\Services\Implementation\Exam\ExamQuestionService;
use App\Validators\Exam\ExamQuestionValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_exam_question_list_and_default_paginate_qtd()
    {
        $exam_question = ExamQuestion::factory()->count(15)->create([
            'exam_id' => Exam::factory()->create()->id,
        ]);

        $paginated = new LengthAwarePaginator($exam_question->take(10), 10,10,1);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('getExamQuestions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $this->withoutExceptionHandling();

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([]);

        $result = $service->list($dto);
        $json = $result->items();

        $this->assertCount(10, $json);
        foreach ($json as $k => $examQuestionResult) {
            $this->assertEquals($exam_question[$k]->id, $examQuestionResult['id']);
            $this->assertEquals($exam_question[$k]->exam->id, $examQuestionResult['exam']['id']);
            $this->assertEquals($exam_question[$k]->question, $examQuestionResult['question']);
            $this->assertEquals($exam_question[$k]->question_type, $examQuestionResult['question_type']);
            $this->assertEquals($exam_question[$k]->options, $examQuestionResult['options']);
            $this->assertEquals($exam_question[$k]->correct_answer, $examQuestionResult['correct_answer']);
            $this->assertEquals($exam_question[$k]->score, $examQuestionResult['score']);
            $this->assertEquals($exam_question[$k]->created_at, $examQuestionResult['created_at']);
            $this->assertEquals($exam_question[$k]->updated_at, $examQuestionResult['updated_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $exam_question = ExamQuestion::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($exam_question->take(8), 10,8,1);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('getExamQuestions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray(['perPage' => 8]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_by_one_exam_id_exams_list()
    {
        $exam = Exam::factory()->create();
        $exam_questionFiltered = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        ExamQuestion::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_questionFiltered], 10,8,1);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('getExamQuestions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray(['exam_id' => $exam->id]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($exam_questionFiltered->exam->id, $json[0]['exam']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_exam_id_exams_list()
    {
        $exam1 = Exam::factory()->create();
        $exam2 = Exam::factory()->create();

        $exam_question1 = ExamQuestion::factory()->create(['exam_id' => $exam1->id]);
        $exam_question2 = ExamQuestion::factory()->create(['exam_id' => $exam2->id]);
        ExamQuestion::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_question1, $exam_question2], 10,8,1);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('getExamQuestions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray(['exam_id' => [$exam1->id, $exam2->id]]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($exam_question1->exam->id, $json[0]['exam']['id']);
        $this->assertEquals($exam_question2->exam->id, $json[1]['exam']['id']);
    }

    #[Test]
    public function it_fails_filters_by_exam_id_exams_list()
    {
        $exam = Exam::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('list');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray(['exam_id' => [$exam->name]]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The exam id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_exam_question_find_by_id()
    {
        $exam_question = ExamQuestion::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('getExamQuestionById')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $result = $service->show($exam_question->id);

        $this->assertEquals($exam_question->id, $result->id);
        $this->assertEquals($exam_question->exam->id, $result->exam->id);
        $this->assertEquals($exam_question->question, $result->question);
        $this->assertEquals($exam_question->question_type, $result->question_type);
        $this->assertEquals($exam_question->options, $result->options);
        $this->assertEquals($exam_question->correct_answer, $result->correct_answer);
        $this->assertEquals($exam_question->score, $result->score);
        $this->assertEquals($exam_question->created_at, $result->created_at);
        $this->assertEquals($exam_question->updated_at, $result->updated_at);
    }

    #[Test]
    public function it_returns_validation_exception_for_non_existent_exam_question_find_by_id()
    {
        $randomId = random_int(10000, 99999);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('getExamQuestionById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_exam_question_and_returns_correct_structure()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory([
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value,
            'options' => [1 => 'teste1', 2 => 'teste2'],
        ])->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('create')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $this->withoutExceptionHandling();

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $exam_question->options,
            'correct_answer' => 1,
            'score' => $exam_question->score,
        ]);
        $result = $service->create($dto);

        $this->assertEquals($exam_question->id, $result->id);
        $this->assertEquals($exam_question->exam->id, $result->exam->id);
        $this->assertEquals($exam_question->question, $result->question);
        $this->assertEquals($exam_question->question_type, $result->question_type);
        $this->assertEquals($exam_question->options, $result->options);
        $this->assertEquals($exam_question->correct_answer, $result->correct_answer);
        $this->assertEquals($exam_question->score, $result->score);
    }

    #[Test]
    public function it_validates_exam_not_exists_create()
    {
        $exam_question = ExamQuestion::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('create');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => 999,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $exam_question->options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected exam id is invalid.');
        $service->create($dto);
    }

    #[Test]
    public function it_validates_options_not_valid_json_index_create()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $options = [
            'abc' => 5,
            "2" => 6,
            '3' => 'should be error'
        ];

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('create');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O índice do json não é um inteiro válido.");
        $service->create($dto);
    }

    #[Test]
    public function it_validates_options_not_valid_json_value_null_create()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $options = [
            '1' => 5,
            '2' => 6,
            '3' => null
        ];

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('create');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser null");
        $service->create($dto);
    }

    #[Test]
    public function it_validates_options_not_valid_json_value_empty_string_create()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $options = [
            '1' => 5,
            '2' => 6,
            '3' => ''
        ];

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('create');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser uma string vazia");
        $service->create($dto);
    }

    #[Test]
    public function it_validates_question_type_multiple_choice_correct_answer_not_an_array_create()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('create');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => $exam_question->options,
            'correct_answer' => 1,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Resposta precisa ser um array.");
        $service->create($dto);
    }

    #[Test]
    public function it_validates_question_type_multiple_choice_correct_answer_array_values_not_integers_create()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('create');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => [1 => 'teste1', 2 => 'teste2', 3 => 'teste3'],
            'correct_answer' => [1, 4],
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Answer must be a valid value on options.");
        $service->create($dto);
    }

    #[Test]
    public function it_validates_question_type_simple_choice_correct_answer_not_integers_create()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('create');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value,
            'options' => [1 => 'teste1', 2 => 'teste2'],
            'correct_answer' => json_encode(3),
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Answer must be a valid value on options.");
        $service->create($dto);
    }

    #[Test]
    public function it_validates_question_type_true_false_correct_answer_not_array_create()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('create');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => $exam_question->options,
            'correct_answer' => true,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Resposta precisa ser um array.");
        $service->create($dto);
    }

    #[Test]
    public function it_updates_exam_question_and_returns_correct_structure()
    {
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam
        ]);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('update')
            ->once()
            ->andReturn($exam_question);
        $examQuestionRepository->shouldReceive('getExamQuestionById')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value,
            'options' => [1 => 'teste1', 2 => 'teste2'],
            'correct_answer' => 1,
            'score' => $exam_question->score,
        ]);
        $result = $service->update($dto, $exam_question->id);

        $this->assertEquals($exam_question->id, $result->id);
        $this->assertEquals($exam_question->exam->id, $result->exam->id);
        $this->assertEquals($exam_question->question, $result->question);
        $this->assertEquals($exam_question->question_type, $result->question_type);
        $this->assertEquals($exam_question->options, $result->options);
        $this->assertEquals($exam_question->correct_answer, $result->correct_answer);
        $this->assertEquals($exam_question->score, $result->score);
        $this->assertEquals($exam_question->created_at, $result->created_at);
        $this->assertEquals($exam_question->updated_at, $result->updated_at);
    }

    #[Test]
    public function it_validates_exam_cannot_be_changed_update()
    {
        $exam_question = ExamQuestion::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('update');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => 999,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $exam_question->options,
            'correct_answer' => 1,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Exam id cannot be changed');
        $service->update($dto, $exam_question->id);
    }

    #[Test]
    public function it_validates_options_not_valid_json_index_update()
    {
        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id
        ]);

        $options = [
            'abc' => 5,
            "2" => 6,
            '3' => 'should be error'
        ];

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('update');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O índice do json não é um inteiro válido.");
        $service->update($dto, $exam_question->id);
    }

    #[Test]
    public function it_validates_options_not_valid_json_value_null_update()
    {
        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id
        ]);

        $options = [
            '1' => 5,
            '2' => 6,
            '3' => null
        ];

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('update');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser null");
        $service->update($dto, $exam_question->id);
    }

    #[Test]
    public function it_validates_options_not_valid_json_value_empty_string_update()
    {
        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id
        ]);

        $options = [
            '1' => 5,
            '2' => 6,
            '3' => ''
        ];

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('update');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type->value,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("O valor do json não pode ser uma string vazia");
        $service->update($dto, $exam_question->id);
    }

    #[Test]
    public function it_validates_question_type_multiple_choice_correct_answer_not_an_array_update()
    {
        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id
        ]);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('update');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => $exam_question->options,
            'correct_answer' => 1,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Resposta precisa ser um array.");
        $service->update($dto, $exam_question->id);
    }

    #[Test]
    public function it_validates_question_type_multiple_choice_correct_answer_array_values_not_integers_update()
    {
        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id
        ]);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('update');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => [1 => 'teste1', 2 => 'teste2', 3 => 'teste3'],
            'correct_answer' => [1, 4],
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Answer must be a valid value on options.");
        $service->update($dto, $exam_question->id);
    }

    #[Test]
    public function it_validates_question_type_simple_choice_correct_answer_not_integers_update()
    {
        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id
        ]);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('update');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::SIMPLE_CHOICE->value,
            'options' => [1 => 'teste1', 2 => 'teste2'],
            'correct_answer' => json_encode(3),
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Answer must be a valid value on options.");
        $service->update($dto, $exam_question->id);
    }

    #[Test]
    public function it_validates_question_type_true_false_correct_answer_not_array_update()
    {
        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id
        ]);

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldNotReceive('update');

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $dto = ExamQuestionServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => $exam_question->options,
            'correct_answer' => true,
            'score' => $exam_question->score,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage("Resposta precisa ser um array.");
        $service->update($dto, $exam_question->id);
    }

    #[Test]
    public function it_deletes_exam_question_and_returns_204()
    {
        $exam_question = ExamQuestion::factory()->create();

        $examQuestionRepository = Mockery::mock(ExamQuestionRepositoryInterface::class);
        $examQuestionRepository->shouldReceive('delete')->once();
        $examQuestionRepository->shouldReceive('getExamQuestionById')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionRepositoryInterface::class, $examQuestionRepository);

        $service = new ExamQuestionService($examQuestionRepository, new ExamQuestionValidator());
        $service->delete($exam_question->id);
    }
}
