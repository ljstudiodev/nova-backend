<?php

namespace DTO\Service;

use App\DTO\Service\User\UserServiceDTO;
use App\Enums\OrderDirection;
use App\Enums\RoleNames;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserServiceDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'role' => 'Admin',
            'user_doc' => '123.456.789-00',
            'phone' => '11999999999',
            'customer_id' => 1,
            'courses' => [
                ['is_completed' => 1],
                ['is_completed' => 0]
            ],
            'groups' => [1, 2, 3],
            'perPage' => 10,
            "orderColumn" => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = UserServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['email'], $dto->email);
        $this->assertEquals($data['password'], $dto->password);
        $this->assertEquals(RoleNames::tryFrom($data['role']), $dto->role);
        $this->assertEquals($data['user_doc'], $dto->user_doc);
        $this->assertEquals($data['phone'], $dto->phone);
        $this->assertEquals($data['customer_id'], $dto->customer_id);
        $this->assertIsArray($dto->courses);
        $this->assertCount(2,$dto->courses);
        $this->assertIsArray($dto->groups);
        $this->assertCount(3,$dto->groups);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals(OrderDirection::tryFrom($data['orderDirection']), $dto->orderDirection);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }

    #[Test]
    public function it_creates_dto_from_array_with_required_fields(){
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'role' => 'Admin',
            'user_doc' => '123.456.789-00',
        ];

        $dto = UserServiceDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['email'], $dto->email);
        $this->assertEquals($data['password'], $dto->password);
        $this->assertEquals(RoleNames::tryFrom($data['role']), $dto->role);
        $this->assertEquals($data['user_doc'], $dto->user_doc);
        $this->assertNull($dto->phone);
        $this->assertNull($dto->customer_id);
        $this->assertNull($dto->courses);
        $this->assertNull($dto->groups);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'secret123',
            'role' => 'Manager',
            'user_doc' => '987.654.321-00',
            'phone' => '11988888888',
            'customer_id' => 2,
            'courses' => [['is_completed' => 1]],
            'groups' => [1],
            'perPage' => 10,
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];
        $dto = UserServiceDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->email, $array['email']);
        $this->assertEquals($dto->password, $array['password']);
        $this->assertEquals($dto->role, $array['role']);
        $this->assertEquals($dto->user_doc, $array['user_doc']);
        $this->assertEquals($dto->phone, $array['phone']);
        $this->assertEquals($dto->customer_id, $array['customer_id']);
        $this->assertArrayHasKey('courses', $array);
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'role' => 'Student',
            'user_doc' => '111.222.333-44',
            'phone' => '11999999999',
            'customer_id' => 5,
            'courses' => [1, 2],
            'groups' => [3, 4],
            'perPage' => 10,
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];

        $dto = UserServiceDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsString($dto->email);
        $this->assertIsString($dto->password);
        $this->assertEquals(RoleNames::tryFrom($data['role']), $dto->role);
        $this->assertIsString($dto->user_doc);
        $this->assertIsString($dto->phone);
        $this->assertIsInt($dto->customer_id);
        $this->assertIsArray($dto->courses);
        $this->assertIsArray($dto->groups);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = UserServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

    #[Test]
    public function it_creates_dto_from_array_with_instructor_id()
    {
        $dto = UserServiceDTO::fromArray(['instructor_id' => 9]);

        $this->assertSame(9, $dto->instructor_id);
    }

    #[Test]
    public function it_defaults_instructor_id_to_null_when_omitted()
    {
        $dto = UserServiceDTO::fromArray([]);

        $this->assertNull($dto->instructor_id);
    }

    #[Test]
    public function it_includes_instructor_id_when_converting_to_array()
    {
        $dto = UserServiceDTO::fromArray(['instructor_id' => 9]);

        $array = $dto->toArray();

        $this->assertEquals($dto->instructor_id, $array['instructor_id']);
    }
}
