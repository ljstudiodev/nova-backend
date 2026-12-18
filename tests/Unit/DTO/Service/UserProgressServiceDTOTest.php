<?php

namespace DTO\Service;

use App\DTO\Service\User\UserProgressServiceDTO;
use App\Enums\OrderDirection;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProgressServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => 1,
            'lesson_id' => 1,
            'is_completed' => false,
            'completed_at' => null,
            'only_not_completed_courses' => false,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = UserProgressServiceDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['lesson_id'], $dto->lesson_id);
        $this->assertEquals($data['is_completed'], $dto->is_completed);
        $this->assertEquals($data['completed_at'], $dto->completed_at);
        $this->assertEquals($data['only_not_completed_courses'], $dto->only_not_completed_courses);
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
            'user_id' => 1,
            'lesson_id' => 1,
            'is_completed' => false,
            'completed_at' => null,
            'only_not_completed_courses' => true,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
        ];
        $dto = UserProgressServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($data['user_id'], $array['user_id']);
        $this->assertEquals($data['lesson_id'], $array['lesson_id']);
        $this->assertEquals($data['is_completed'], $array['is_completed']);
        $this->assertEquals($data['completed_at'], $array['completed_at']);
        $this->assertEquals($data['only_not_completed_courses'], $array['only_not_completed_courses']);
        $this->assertEquals($data['perPage'], $array['perPage']);
        $this->assertEquals($data['orderColumn'], $array['orderColumn']);
        $this->assertEquals($data['orderDirection'], $array['orderDirection']->value);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'user_id' => 1,
            'lesson_id' => 1,
            'is_completed' => false,
            'completed_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'only_not_completed_courses' => true,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC->value,
        ];

        $dto = UserProgressServiceDTO::fromArray($data);

        $this->assertIsInt($dto->lesson_id);
        $this->assertIsInt($dto->user_id);
        $this->assertIsBool($dto->is_completed);
        $this->assertIsString($dto->completed_at);
        $this->assertIsBool($dto->only_not_completed_courses);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = UserProgressServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
