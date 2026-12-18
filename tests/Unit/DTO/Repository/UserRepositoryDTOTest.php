<?php

namespace DTO\Repository;

use App\DTO\Repository\User\UserRepositoryDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'user_doc' => '123.456.789-00',
            'phone' => '11999999999',
            'customer_id' => 1,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = UserRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['email'], $dto->email);
        $this->assertEquals($data['password'], $dto->password);
        $this->assertEquals($data['user_doc'], $dto->user_doc);
        $this->assertEquals($data['phone'], $dto->phone);
        $this->assertEquals($data['customer_id'], $dto->customer_id);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_creates_dto_from_array_with_required_fields(){
        $data = [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
            'user_doc' => '123.456.789-00',
        ];

        $dto = UserRepositoryDTO::fromArray($data);

        $this->assertEquals($data['name'], $dto->name);
        $this->assertEquals($data['email'], $dto->email);
        $this->assertEquals($data['password'], $dto->password);
        $this->assertEquals($data['user_doc'], $dto->user_doc);
        $this->assertNull($dto->phone);
        $this->assertNull($dto->customer_id);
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
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = UserRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->name, $array['name']);
        $this->assertEquals($dto->email, $array['email']);
        $this->assertEquals($dto->password, $array['password']);
        $this->assertEquals($dto->user_doc, $array['user_doc']);
        $this->assertEquals($dto->phone, $array['phone']);
        $this->assertEquals($dto->customer_id, $array['customer_id']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'user_doc' => '111.222.333-44',
            'phone' => '11999999999',
            'customer_id' => 5,
            'perPage' => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = UserRepositoryDTO::fromArray($data);

        $this->assertIsString($dto->name);
        $this->assertIsString($dto->email);
        $this->assertIsString($dto->password);
        $this->assertIsString($dto->user_doc);
        $this->assertIsString($dto->phone);
        $this->assertIsInt($dto->customer_id);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = UserRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

    #[Test]
    public function it_creates_dto_from_array_with_instructor_id()
    {
        $dto = UserRepositoryDTO::fromArray(['instructor_id' => 7]);

        $this->assertSame(7, $dto->instructor_id);
    }

    #[Test]
    public function it_defaults_instructor_id_to_null_when_omitted()
    {
        $dto = UserRepositoryDTO::fromArray([]);

        $this->assertNull($dto->instructor_id);
    }

}
