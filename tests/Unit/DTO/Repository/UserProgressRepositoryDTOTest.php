<?php

namespace DTO\Repository;

use App\DTO\Repository\User\UserProgressRepositoryDTO;
use App\Enums\OrderDirection;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProgressRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => 1,
            'lesson_id' => 1,
            'is_completed' => false,
            'completed_at' => null,
            'only_not_completed_courses' => true,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = UserProgressRepositoryDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['lesson_id'], $dto->lesson_id);
        $this->assertEquals($data['is_completed'], $dto->is_completed);
        $this->assertEquals($data['completed_at'], $dto->completed_at);
        $this->assertEquals($data['only_not_completed_courses'], $dto->only_not_completed_courses);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'user_id' => 1,
            'lesson_id' => 1,
            'is_completed' => false,
            'completed_at' => null,
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = UserProgressRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($data['user_id'], $array['user_id']);
        $this->assertEquals($data['lesson_id'], $array['lesson_id']);
        $this->assertEquals($data['is_completed'], $array['is_completed']);
        $this->assertEquals($data['completed_at'], $array['completed_at']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'user_id' => 1,
            'lesson_id' => 1,
            'is_completed' => false,
            'only_not_completed_courses' => true,
            'completed_at' => Carbon::now()->format('Y-m-d H:i:s'),
            'perPage' => 10,
            'orderColumn' => 'id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = UserProgressRepositoryDTO::fromArray($data);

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
        $dto = UserProgressRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
