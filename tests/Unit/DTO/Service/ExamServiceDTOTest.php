<?php

namespace DTO\Service;

use App\DTO\Service\Exam\ExamServiceDTO;
use App\Enums\OrderDirection;
use App\Models\Course;
use App\Models\Node;
use App\Models\User;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'New Exam',
            'description' => 'description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'duration_minutes' => 15,
            'passing_score' => '5.00',
            'max_attempts' => 3,
            'is_active' => true,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = ExamServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['description'], $dto->description);
        $this->assertEquals($data['created_by'], $dto->created_by);
        $this->assertEquals($data['node_id'], $dto->node_id);
        $this->assertEquals($data['course_id'], $dto->course_id);
        $this->assertEquals($data['duration_minutes'], $dto->duration_minutes);
        $this->assertEquals($data['passing_score'], $dto->passing_score);
        $this->assertEquals($data['max_attempts'], $dto->max_attempts);
        $this->assertEquals($data['is_active'], $dto->is_active);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'New Exam',
            'description' => 'description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'duration_minutes' => 15,
            'passing_score' => '5.00',
            'max_attempts' => 3,
            'is_active' => true,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = ExamServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->description, $array['description']);
        $this->assertEquals($dto->created_by, $array['created_by']);
        $this->assertEquals($dto->node_id, $array['node_id']);
        $this->assertEquals($dto->course_id, $array['course_id']);
        $this->assertEquals($dto->duration_minutes, $array['duration_minutes']);
        $this->assertEquals($dto->passing_score, $array['passing_score']);
        $this->assertEquals($dto->max_attempts, $array['max_attempts']);
        $this->assertEquals($dto->is_active, $array['is_active']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'New Exam',
            'description' => 'description',
            'created_by' => User::factory()->create()->id,
            'node_id' => Node::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'duration_minutes' => 15,
            'passing_score' => '5.00',
            'max_attempts' => 3,
            'is_active' => true,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = ExamServiceDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsString($dto->description);
        $this->assertIsInt($dto->created_by);
        $this->assertIsInt($dto->node_id);
        $this->assertIsInt($dto->course_id);
        $this->assertIsInt($dto->duration_minutes);
        $this->assertIsNumeric($dto->passing_score);
        $this->assertIsInt($dto->max_attempts);
        $this->assertIsBool($dto->is_active);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = ExamServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
