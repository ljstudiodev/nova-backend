<?php

namespace DTO\Repository;

use App\DTO\Repository\CustomerRepositoryDTO;
use App\Enums\OrderDirection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerRepositoryDTOTest extends TestCase
{
    #[Test]
    public function it_creates_dto_from_array_with_all_fields()
    {
        $data = [
            "tenant_id" => 1,
            "company_alias" => "Acme Nova",
            "company_name" => "Acme Corp Nova Ltda.",
            "company_doc" => '123456789',
            "phone" => "1122222222",
            "site" => "www.example.com",
            "country_id" => 1,
            "state" => "São Paulo",
            "city" => "Cidade Exemplo",
            "zipcode" => "00000-000",
            "address" => "Thales dos Santos Freire 565",
            "perPage" => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = CustomerRepositoryDTO::fromArray($data);

        $this->assertEquals($data['tenant_id'], $dto->tenant_id);
        $this->assertEquals($data['company_alias'], $dto->company_alias);
        $this->assertEquals($data['company_name'], $dto->company_name);
        $this->assertEquals($data['company_doc'], $dto->company_doc);
        $this->assertEquals($data['phone'], $dto->phone);
        $this->assertEquals($data['site'], $dto->site);
        $this->assertEquals($data['country_id'], $dto->country_id);
        $this->assertEquals($data['state'], $dto->state);
        $this->assertEquals($data['city'], $dto->city);
        $this->assertEquals($data['zipcode'], $dto->zipcode);
        $this->assertEquals($data['address'], $dto->address);
        $this->assertEquals($data['perPage'], $dto->perPage);
        $this->assertEquals($data['orderColumn'], $dto->orderColumn);
        $this->assertEquals($data['orderDirection'], $dto->orderDirection);
    }

    #[Test]
    public function it_converts_dto_to_array()
    {
        $data = [
            "tenant_id" => 1,
            "company_alias" => "Acme Nova",
            "company_name" => "Acme Corp Nova Ltda.",
            "company_doc" => '123456789',
            "phone" => "1122222222",
            "site" => "www.example.com",
            "country_id" => 1,
            "state" => "São Paulo",
            "city" => "Cidade Exemplo",
            "zipcode" => "00000-000",
            "address" => "Thales dos Santos Freire 565",
            "perPage" => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];
        $dto = CustomerRepositoryDTO::fromArray($data);

        $array = $dto->toArray();

        $this->assertIsArray($array);
        $this->assertEquals($dto->tenant_id, $array['tenant_id']);
        $this->assertEquals($dto->company_alias, $array['company_alias']);
        $this->assertEquals($dto->company_name, $array['company_name']);
        $this->assertEquals($dto->company_doc, $array['company_doc']);
        $this->assertEquals($dto->phone, $array['phone']);
        $this->assertEquals($dto->site, $array['site']);
        $this->assertEquals($dto->country_id, $array['country_id']);
        $this->assertEquals($dto->state, $array['state']);
        $this->assertEquals($dto->city, $array['city']);
        $this->assertEquals($dto->zipcode, $array['zipcode']);
        $this->assertEquals($dto->address, $array['address']);
    }

    #[Test]
    public function it_validates_correct_data_types()
    {
        $data = [
            "tenant_id" => 1,
            "company_alias" => "Acme Nova",
            "company_name" => "Acme Corp Nova Ltda.",
            "company_doc" => '123456789',
            "phone" => "1122222222",
            "site" => "www.example.com",
            "country_id" => 1,
            "state" => "São Paulo",
            "city" => "Cidade Exemplo",
            "zipcode" => "00000-000",
            "address" => "Thales dos Santos Freire 565",
            "perPage" => 10,
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::ASC,
        ];

        $dto = CustomerRepositoryDTO::fromArray($data);

        $this->assertIsInt($dto->tenant_id);
        $this->assertIsString($dto->company_alias);
        $this->assertIsString($dto->company_name);
        $this->assertIsString($dto->company_doc);
        $this->assertIsString($dto->phone);
        $this->assertIsString($dto->site);
        $this->assertIsInt($dto->country_id);
        $this->assertIsString($dto->state);
        $this->assertIsString($dto->city);
        $this->assertIsString($dto->zipcode);
        $this->assertIsString($dto->address);
        $this->assertIsInt($dto->perPage);
        $this->assertIsString($dto->orderColumn);
        $this->assertInstanceOf(OrderDirection::class, $dto->orderDirection);
    }

    #[Test]
    public function it_accepts_perpage_as_the_string_all()
    {
        $dto = CustomerRepositoryDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }

}
