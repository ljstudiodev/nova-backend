<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Services\Contracts\Exam\ExamQuestionServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_exam_question_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $exam_question = ExamQuestion::factory()->count(15)->create([
            'exam_id' => Exam::factory()->create()->id,
        ]);

        $paginated = new LengthAwarePaginator($exam_question->take(10), 10,10,1);

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/exam-questions/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'exam',
                    'question',
                    'question_type',
                    'options',
                    'correct_answer',
                    'score',
                    'created_at',
                    'updated_at'
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $exam_question) {
            $this->assertIsInt($exam_question['id']);
            $this->assertIsArray($exam_question['exam']);
            $this->assertIsString($exam_question['question']);
            $this->assertIsString($exam_question['question_type']);
            $this->assertIsString($exam_question['options']);
            $this->assertIsNumeric($exam_question['correct_answer']);
            $this->assertIsNumeric($exam_question['score']);
            $this->assertIsString($exam_question['created_at']);
            $this->assertIsString($exam_question['updated_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $exam_question = ExamQuestion::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($exam_question->take(8), 10,8,1);

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->getJson('/api/exam-questions/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_by_one_exam_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();
        $exam_questionFiltered = ExamQuestion::factory()->create(['exam_id' => $exam->id]);
        ExamQuestion::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_questionFiltered], 10,8,1);

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->getJson("/api/exam-questions/list?exam_id=$exam->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($exam_questionFiltered->exam->id, $json[0]['exam']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_exam_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $exam1 = Exam::factory()->create();
        $exam2 = Exam::factory()->create();

        $exam_question1 = ExamQuestion::factory()->create(['exam_id' => $exam1->id]);
        $exam_question2 = ExamQuestion::factory()->create(['exam_id' => $exam2->id]);
        ExamQuestion::factory()->create();

        $paginated = new LengthAwarePaginator([$exam_question1, $exam_question2], 10,8,1);

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->getJson("/api/exam-questions/list?exam_id[]=$exam1->id&exam_id[]=$exam2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($exam_question1->exam->id, $json[0]['exam']['id']);
        $this->assertEquals($exam_question2->exam->id, $json[1]['exam']['id']);
    }

    #[Test]
    public function it_fails_filters_by_exam_id_exams_list()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('list');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->getJson("/api/exam-questions/list?exam_id=$exam->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The exam id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_exam_question_find_by_id()
    {
        $user = $this->authenticatedUser();
        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('show')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->getJson("/api/exam-questions/{$exam_question->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertJsonStructure([
            'data' => [
                'id',
                'exam',
                'question',
                'question_type',
                'options',
                'correct_answer',
                'score',
                'created_at',
                'updated_at'
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['exam']);
        $this->assertIsString($json['question']);
        $this->assertIsString($json['question_type']);
        $this->assertJson($json['options']);
        $this->assertIsNumeric($exam_question['correct_answer']);
        $this->assertIsNumeric($json['score']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_exam_question_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/exam-questions/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_exam_question_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('create')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson('/api/exam-questions/create', [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'exam',
                'question',
                'question_type',
                'options',
                'correct_answer',
                'score',
                'created_at',
                'updated_at'
            ]
        ]);

        $response->assertJsonFragment(['id' => $exam_question->id]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['exam']);
        $this->assertIsString($json['question']);
        $this->assertIsString($json['question_type']);
        $this->assertJson($json['options']);
        $this->assertIsInt($json['correct_answer']);
        $this->assertIsNumeric($json['score']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_validates_exam_not_exists_create()
    {
        $user = $this->authenticatedUser();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('create');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->postJson('/api/exam-questions/create', [
            'exam_id' => 999,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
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
    public function it_validates_options_not_valid_json_create()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $options = [
            '' => 5,
            "2" => 6,
            'abc' => 'should be error'
        ];

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('create');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->postJson('/api/exam-questions/create', [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("O índice do json não é um inteiro válido.", $json['message']);
    }

    #[Test]
    public function it_validates_options_value_null_create()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $options = [
            1 => 5,
            2 => 6,
            3 => null,
        ];

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('create');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->postJson('/api/exam-questions/create', [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("O valor do json não pode ser null", $json['message']);
    }

    #[Test]
    public function it_normalizes_options_empty_string_value_to_null_before_validation_create()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $options = [
            1 => 5,
            2 => 6,
            3 => '',
        ];

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('create');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->postJson('/api/exam-questions/create', [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("O valor do json não pode ser null", $json['message']);
    }

    #[Test]
    public function it_validates_correct_answer_not_integer_or_array_of_integers_create()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('create');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->postJson('/api/exam-questions/create', [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => 'abc',
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("The correct answer must be an integer or an array of integers.", $json['message']);
    }

    #[Test]
    public function it_validates_correct_answer_array_containing_non_integer_create()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('create');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->postJson('/api/exam-questions/create', [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => [1, 'abc'],
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("The correct answer must be an integer or an array of integers.", $json['message']);
    }

    #[Test]
    public function it_accepts_correct_answer_as_array_of_integers_create()
    {
        $user = $this->authenticatedUser();
        $exam = Exam::factory()->create();

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('create')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->postJson('/api/exam-questions/create', [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => [1, 2],
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_updates_exam_question_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();

        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id,
        ]);

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('update')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/exam-questions/$exam_question->id", [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'exam',
                'question',
                'question_type',
                'options',
                'correct_answer',
                'score',
                'created_at',
                'updated_at'
            ]
        ]);

        $response->assertJsonFragment(['id' => $exam_question->id]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['exam']);
        $this->assertIsString($json['question']);
        $this->assertIsString($json['question_type']);
        $this->assertJson($json['options']);
        $this->assertIsInt($json['correct_answer']);
        $this->assertIsNumeric($json['score']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_validates_exam_cannot_be_changed_update()
    {
        $user = $this->authenticatedUser();
        Exam::factory()->create(['id' => 99]);

        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('update');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->patchJson("/api/exam-questions/$exam_question->id", [
            'exam_id' => 999,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals('Exam id cannot be changed', $json['message']);
    }

    #[Test]
    public function it_validates_options_not_valid_json_update()
    {
        $user = $this->authenticatedUser();

        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id,
        ]);

        $options = [
            '' => 5,
            "2" => 6,
            'abc' => 'should be error'
        ];

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('create');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->patchJson("/api/exam-questions/$exam_question->id", [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("O índice do json não é um inteiro válido.", $json['message']);
    }

    #[Test]
    public function it_validates_options_value_null_update()
    {
        $user = $this->authenticatedUser();

        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id,
        ]);

        $options = [
            1 => 5,
            2 => 6,
            3 => null,
        ];

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('update');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->patchJson("/api/exam-questions/$exam_question->id", [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("O valor do json não pode ser null", $json['message']);
    }

    #[Test]
    public function it_normalizes_options_empty_string_value_to_null_before_validation_update()
    {
        $user = $this->authenticatedUser();

        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id,
        ]);

        $options = [
            1 => 5,
            2 => 6,
            3 => '',
        ];

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('update');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->patchJson("/api/exam-questions/$exam_question->id", [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $options,
            'correct_answer' => $exam_question->correct_answer,
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("O valor do json não pode ser null", $json['message']);
    }

    #[Test]
    public function it_validates_correct_answer_not_integer_or_array_of_integers_update()
    {
        $user = $this->authenticatedUser();

        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id,
        ]);

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('update');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->patchJson("/api/exam-questions/$exam_question->id", [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => 'abc',
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("The correct answer must be an integer or an array of integers.", $json['message']);
    }

    #[Test]
    public function it_validates_correct_answer_array_containing_non_integer_update()
    {
        $user = $this->authenticatedUser();

        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id,
        ]);

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('update');

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->patchJson("/api/exam-questions/$exam_question->id", [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => [1, 'abc'],
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals("The correct answer must be an integer or an array of integers.", $json['message']);
    }

    #[Test]
    public function it_accepts_correct_answer_as_array_of_integers_update()
    {
        $user = $this->authenticatedUser();

        $exam = Exam::factory()->create();
        $exam_question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id,
        ]);

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('update')
            ->once()
            ->andReturn($exam_question);

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->patchJson("/api/exam-questions/$exam_question->id", [
            'exam_id' => $exam->id,
            'question' => $exam_question->question,
            'question_type' => $exam_question->question_type,
            'options' => $exam_question->options,
            'correct_answer' => [1, 2],
            'score' => $exam_question->score,
            'created_at' => $exam_question->created_at,
            'updated_at' => $exam_question->updated_at,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_deletes_exam_question_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldReceive('delete')->once();

        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($user)->deleteJson("/api/exam-questions/{$exam_question->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_forces_exam_id_to_trainer_own_exams(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $ownExam = Exam::factory()->create(['created_by' => $trainer->id]);
        $otherExam = Exam::factory()->create();

        $service = Mockery::mock(ExamQuestionServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($ownExam, $otherExam) {
                $ids = collect($dto->exam_id);
                return $ids->contains($ownExam->id) && !$ids->contains($otherExam->id);
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(ExamQuestionServiceInterface::class, $service);

        $response = $this->actingAs($trainer)->getJson("/api/exam-questions/list?exam_id[]={$otherExam->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_exam_id_for_non_trainer(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $exam = Exam::factory()->create();

        $service = Mockery::mock(ExamQuestionServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($exam) {
                return collect($dto->exam_id)->contains($exam->id);
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(ExamQuestionServiceInterface::class, $service);

        $response = $this->actingAs($admin)->getJson("/api/exam-questions/list?exam_id[]={$exam->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_returns_404_when_exam_question_does_not_exist_on_delete(): void
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->deleteJson('/api/exam-questions/99999', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_denies_delete_when_policy_forbids(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $examQuestion = ExamQuestion::factory()->create();

        $response = $this->actingAs($student)->deleteJson("/api/exam-questions/{$examQuestion->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_denies_update_when_role_has_no_permission(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $exam_question = ExamQuestion::factory()->create();

        $examQuestionService = Mockery::mock(ExamQuestionServiceInterface::class);
        $examQuestionService->shouldNotReceive('update');
        $this->app->instance(ExamQuestionServiceInterface::class, $examQuestionService);

        $response = $this->actingAs($student)->patchJson("/api/exam-questions/{$exam_question->id}", [
            'exam_id'        => $exam_question->exam_id,
            'question'       => $exam_question->question,
            'question_type'  => $exam_question->question_type,
            'options'        => $exam_question->options,
            'correct_answer' => $exam_question->correct_answer,
            'score'          => $exam_question->score,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/exam-questions/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/exam-questions/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/exam-questions/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->patchJson("/api/exam-questions/1", [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/exam-questions/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }
}
