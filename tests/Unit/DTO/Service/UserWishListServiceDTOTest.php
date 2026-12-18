<?php

namespace DTO\Service;

use App\DTO\Service\User\UserWishListServiceDTO;
use App\Enums\OrderDirection;
use App\Models\Course;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserWishListServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'perPage' => 10,
            'orderColumn' => 'user_id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = UserWishListServiceDTO::fromArray($data);

        $this->assertEquals($data['user_id'], $dto->user_id);
        $this->assertEquals($data['course_id'], $dto->course_id);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_creates_dto_from_empty_array_with_all_nullable_fields()
    {
        $dto = UserWishListServiceDTO::fromArray([]);

        $this->assertNull($dto->user_id);
        $this->assertNull($dto->course_id);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'perPage' => 10,
            'orderColumn' => 'course_id',
            'orderDirection' => OrderDirection::DESC,
        ];

        $dto = UserWishListServiceDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->user_id, $array['user_id']);
        $this->assertEquals($dto->course_id, $array['course_id']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'user_id' => User::factory()->create()->id,
            'course_id' => Course::factory()->create()->id,
            'perPage' => 10,
            'orderColumn' => 'user_id',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = UserWishListServiceDTO::fromArray($data);

        $this->assertIsInt($dto->user_id);
        $this->assertIsInt($dto->course_id);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = UserWishListServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
