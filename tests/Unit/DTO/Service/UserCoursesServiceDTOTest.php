<?php

namespace DTO\Service;

use App\DTO\Service\User\UserCoursesServiceDTO;
use App\Enums\OrderDirection;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCoursesServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'course_id' => 1,
            'completed_at' => null,
            'perPage' => 10,
            "orderColumn" => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = UserCoursesServiceDTO::fromArray($data);

        $this->assertEquals($data['course_id'], $dto->course_id);
        $this->assertEquals($data['completed_at'], $dto->completed_at);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals(OrderDirection::tryFrom($data['orderDirection']), $dto->orderDirection);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }
    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'course_id' => 1,
            'completed_at' => null,
            'perPage' => 10,
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];
        $dto = UserCoursesServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->course_id, $array['course_id']);
        $this->assertEquals($dto->completed_at, $array['completed_at']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'course_id' => 1,
            'completed_at' => null,
            'perPage' => 10,
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];

        $dto = UserCoursesServiceDTO::fromArray($data);

        $this->assertNull($dto->completed_at);
        $this->assertIsInt($dto->course_id);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_maps_vendor_id_from_array()
    {
        $data = [
            'course_id'  => 1,
            'vendor_id'  => 7,
        ];

        $dto = UserCoursesServiceDTO::fromArray($data);

        $this->assertEquals(7, $dto->vendor_id);
    }

    #[Test]
    public function it_sets_vendor_id_null_when_not_provided()
    {
        $dto = UserCoursesServiceDTO::fromArray([]);

        $this->assertNull($dto->vendor_id);
    }

    #[Test]
    public function it_includes_vendor_id_in_to_array()
    {
        $data = ['vendor_id' => 3];

        $dto = UserCoursesServiceDTO::fromArray($data);
        $array = $dto->toArray();

        $this->assertArrayHasKey('vendor_id', $array);
        $this->assertEquals(3, $array['vendor_id']);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
