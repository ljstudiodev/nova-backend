<?php

namespace DTO\Repository;

use App\DTO\Repository\Exam\ExamAttemptRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Exam;
use App\Models\User;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamAttemptRepositoryDTOTest extends TestCase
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
            'answers' => [
                1 => 15,
                2 => 20,
                3 => 'text'
            ],
            'started_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'completed_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = ExamAttemptRepositoryDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['exam_id'], $dto->exam_id);
        $this->assertEquals($data['attempt_number'], $dto->attempt_number);
        $this->assertEquals($data['score'], $dto->score);
        $this->assertEquals($data['passed'], $dto->passed);
        $this->assertEquals(json_encode($data['answers']), $dto->answers);
        $this->assertEquals($data['started_at'], $dto->started_at);
        $this->assertEquals($data['completed_at'], $dto->completed_at);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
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
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = ExamAttemptRepositoryDTO::fromArray($data);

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
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = ExamAttemptRepositoryDTO::fromArray($data);

        $this->assertIsInt($dto->user_id);
        $this->assertIsInt($dto->exam_id);
        $this->assertIsInt($dto->attempt_number);
        $this->assertIsNumeric($dto->score);
        $this->assertIsBool($dto->passed);
        $this->assertIsString($dto->answers);
        $this->assertIsString($dto->started_at);
        $this->assertIsString($dto->completed_at);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = ExamAttemptRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
