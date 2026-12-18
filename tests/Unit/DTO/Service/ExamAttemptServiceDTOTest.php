<?php

namespace DTO\Service;

use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Enums\OrderDirection;
use App\Models\Exam;
use App\Models\User;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamAttemptServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'exam_id' => Exam::factory()->create()->id,
            'attempt_number' => 15,
            'score' => '5.00',
            'passed' => true,
            'answers' => json_encode([
                1 => 15,
                2 => 20,
                3 => 'text'
            ]),
            'started_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'completed_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = ExamAttemptServiceDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['exam_id'], $dto->exam_id);
        $this->assertEquals($data['attempt_number'], $dto->attempt_number);
        $this->assertEquals($data['score'], $dto->score);
        $this->assertEquals($data['passed'], $dto->passed);
        $this->assertEquals(json_decode($data['answers'], true), $dto->answers);
        $this->assertEquals($data['started_at'], $dto->started_at);
        $this->assertEquals($data['completed_at'], $dto->completed_at);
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
            'user_id' => User::factory()->create()->id,
            'exam_id' => Exam::factory()->create()->id,
            'attempt_number' => 15,
            'score' => '5.00',
            'passed' => true,
            'answers' => json_encode([
                1 => 15,
                2 => 20,
                3 => 'text'
            ]),
            'started_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'completed_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
        ];

        $dto = ExamAttemptServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->user_id, $array['user_id']);
        $this->assertEquals($dto->exam_id, $array['exam_id']);
        $this->assertEquals($dto->attempt_number, $array['attempt_number']);
        $this->assertEquals($dto->score, $array['score']);
        $this->assertEquals($dto->passed, $array['passed']);
        $this->assertEquals($dto->answers, $array['answers']);
        $this->assertEquals($dto->started_at, $array['started_at']);
        $this->assertEquals($dto->completed_at, $array['completed_at']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'exam_id' => Exam::factory()->create()->id,
            'attempt_number' => 15,
            'score' => '5.00',
            'passed' => true,
            'answers' => json_encode([
                1 => 15,
                2 => 20,
                3 => 'text'
            ]),
            'started_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'completed_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
        ];

        $dto = ExamAttemptServiceDTO::fromArray($data);

        $this->assertIsInt($dto->user_id);
        $this->assertIsInt($dto->exam_id);
        $this->assertIsInt($dto->attempt_number);
        $this->assertIsNumeric($dto->score);
        $this->assertIsBool($dto->passed);
        $this->assertIsArray($dto->answers);
        $this->assertIsString($dto->started_at);
        $this->assertIsString($dto->completed_at);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = ExamAttemptServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
