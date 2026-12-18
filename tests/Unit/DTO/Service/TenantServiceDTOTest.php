<?php

namespace DTO\Service;

use App\DTO\Service\TenantServiceDTO;
use App\Enums\OrderDirection;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TenantServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'Test Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
            'perPage' => 10,
            "orderColumn" => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = TenantServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['dominant_color'], $dto->dominant_color);
        $this->assertEquals($data['secondary_color'], $dto->secondary_color);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals(OrderDirection::tryFrom($data['orderDirection']), $dto->orderDirection);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }

    #[Test]
    public function it_creates_dto_with_only_required_fields(){
        $data = [
            'name' => 'Test Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
        ];

        $dto = TenantServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['dominant_color'], $dto->dominant_color);
        $this->assertEquals($data['secondary_color'], $dto->secondary_color);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'My Tenant',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
            'perPage' => 10,
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];
        $dto = TenantServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertArrayHasKey('name', $array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->dominant_color, $array['dominant_color']);
        $this->assertEquals($dto->secondary_color, $array['secondary_color']);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Tenant Company',
            'dominant_color' => '#FF5733',
            'secondary_color' => '#3498DB',
            'perPage' => 10,
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];

        $dto = TenantServiceDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsString($dto->dominant_color);
        $this->assertIsString($dto->secondary_color);
        $this->assertIsInt(10);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = TenantServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
