<?php

namespace DTO\Service;

use App\DTO\Service\Exam\ExamQuestionServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\QuestionTypes;
use App\Models\Exam;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'exam_id' => Exam::factory()->create()->id,
            'question' => 'Question 1',
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => [
                1 => 'this is a true assertion',
                2 => 'this is a fake assertion',
                3 => 'this is not a fake assertion',
                4 => 'this is not a true assertion',
            ],
            'correct_answer' => 1,
            'score' => 25,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02'],
        ];

        $dto = ExamQuestionServiceDTO::fromArray($data);

        $this->assertEquals($data['exam_id'], $dto->exam_id);
        $this->assertEquals($data['question'], $dto->question);
        $this->assertEquals($data['question_type'], $dto->question_type->value);
        $this->assertEquals($data['options'], $dto->options);
        $this->assertEquals($data['correct_answer'], $dto->correct_answer);
        $this->assertEquals($data['score'], $dto->score);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection->value);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'exam_id' => Exam::factory()->create()->id,
            'question' => 'Question 1',
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => [
                1 => 'this is a true assertion',
                2 => 'this is a fake assertion',
                3 => 'this is not a fake assertion',
                4 => 'this is not a true assertion',
            ],
            'correct_answer' => 1,
            'score' => 25,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02'],
        ];

        $dto = ExamQuestionServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($data['exam_id'], $array['exam_id']);
        $this->assertEquals($data['question'], $array['question']);
        $this->assertEquals($data['question_type'], $array['question_type']->value);
        $this->assertEquals($data['options'], $array['options']);
        $this->assertEquals($data['correct_answer'], $array['correct_answer']);
        $this->assertEquals($data['score'], $array['score']);
        $this->assertEquals($data['perPage'], $array['perPage']);
        $this->assertEquals($data['orderColumn'], $array['orderColumn']);
        $this->assertEquals($data['orderDirection'], $array['orderDirection']->value);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($array['created_at'][0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($array['created_at'][1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($array['updated_at'][0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($array['updated_at'][1])->endOfDay());
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'exam_id' => Exam::factory()->create()->id,
            'question' => 'Question 1',
            'question_type' => QuestionTypes::MULTIPLE_CHOICE->value,
            'options' => [
                1 => 'this is a true assertion',
                2 => 'this is a fake assertion',
                3 => 'this is not a fake assertion',
                4 => 'this is not a true assertion',
            ],
            'correct_answer' => 1,
            'score' => '2.5',
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02'],
        ];

        $dto = ExamQuestionServiceDTO::fromArray($data);

        $this->assertIsInt($dto->exam_id);
        $this->assertIsString($dto->question);
        $this->assertInstanceOf(QuestionTypes::class, $dto->question_type);
        $this->assertIsArray($dto->options);
        $this->assertIsInt($dto->correct_answer);
        $this->assertIsNumeric($dto->score);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
        $this->assertIsArray($dto->created_at);
        $this->assertIsArray($dto->updated_at);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = ExamQuestionServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
