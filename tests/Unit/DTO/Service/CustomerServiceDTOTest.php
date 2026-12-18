<?php

namespace DTO\Service;

use App\DTO\Service\CustomerServiceDTO;
use App\Enums\OrderDirection;
use Carbon\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerServiceDTOTest extends TestCase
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
            "orderColumn" => 'name',
            'orderDirection' => 'ASC',
            'created_at' => ['2026-01-01', '2026-01-02'],
            'updated_at' => ['2026-01-01', '2026-01-02']
        ];

        $dto = CustomerServiceDTO::fromArray($data);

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
        $this->assertEquals(OrderDirection::tryFrom($data['orderDirection']), $dto->orderDirection);
        $this->assertEquals(Carbon::parse($data['created_at'][0])->startOfDay(), Carbon::parse($dto->created_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['created_at'][1])->endOfDay(), Carbon::parse($dto->created_at[1])->endOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][0])->startOfDay(), Carbon::parse($dto->updated_at[0])->startOfDay());
        $this->assertEquals(Carbon::parse($data['updated_at'][1])->endOfDay(), Carbon::parse($dto->updated_at[1])->endOfDay());
    }

    #[Test]
    public function it_creates_dto_from_array_with_only_required_fields(){
        $data = [
            "company_alias" => "Acme Nova",
            "company_name" => "Acme Corp Nova Ltda.",
            "company_doc" => '123456789',
            "country_id" => 1,
            "zipcode" => "00000-000",
        ];

        $dto = CustomerServiceDTO::fromArray($data);

        $this->assertNull($dto->tenant_id);
        $this->assertEquals($data['company_alias'], $dto->company_alias);
        $this->assertEquals($data['company_name'], $dto->company_name);
        $this->assertEquals($data['company_doc'], $dto->company_doc);
        $this->assertNull($dto->phone);
        $this->assertNull($dto->site);
        $this->assertEquals($data['country_id'], $dto->country_id);
        $this->assertNull($dto->state);
        $this->assertNull($dto->city);
        $this->assertEquals($data['zipcode'], $dto->zipcode);
        $this->assertNull($dto->address);
        $this->assertNull($dto->perPage);
        $this->assertNull($dto->orderColumn);
        $this->assertNull($dto->orderDirection);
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
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];
        $dto = CustomerServiceDTO::fromArray($data);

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
        $this->assertEquals($dto->perPage, $array['perPage']);
        $this->assertEquals($dto->orderColumn, $array['orderColumn']);
        $this->assertEquals($dto->orderDirection, $array['orderDirection']);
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
            "orderColumn" => 'name',
            "orderDirection" => 'ASC',
        ];

        $dto = CustomerServiceDTO::fromArray($data);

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
        $dto = CustomerServiceDTO::fromArray(['perPage' => 'all']);

        $this->assertSame('all', $dto->perPage);
        $this->assertIsString($dto->perPage);
    }
}
