<?php

namespace Repository;

use App\DTO\Repository\CustomerRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Tenant;
use App\Repositories\Implementation\CustomerRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerRepositoryTest extends TestCase
{
    private CustomerRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(CustomerRepository::class);
    }

    #[Test]
    public function it_creates_customer()
    {
        $dto = CustomerRepositoryDTO::fromArray([
            'tenant_id' => Tenant::factory()->create()->id,
            'company_alias' => 'Acme Nova Backend',
            'company_name' => 'Acme Corp',
            'company_doc' => 'ABC123',
            'phone' => '11999999999',
            'site' => 'www.example.com',
            'country_id' => Country::factory()->create()->id,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '00000-000',
            'address' => 'Rua Thales dos Santos Freire 565'
        ]);

        $customer = $this->repository->create($dto);

        $this->assertInstanceOf(Customer::class, $customer);
        $this->assertEquals($dto->tenant_id, $customer->tenant_id);
        $this->assertEquals($dto->company_alias, $customer->company_alias);
        $this->assertEquals($dto->company_name, $customer->company_name);
        $this->assertEquals($dto->company_doc, $customer->company_doc);
        $this->assertEquals($dto->phone, $customer->phone);
        $this->assertEquals($dto->site, $customer->site);
        $this->assertEquals($dto->country_id, $customer->country_id);
        $this->assertEquals($dto->state, $customer->state);
        $this->assertEquals($dto->city, $customer->city);
        $this->assertEquals($dto->address, $customer->address);
        $this->assertDatabaseHas('customers', ['company_alias' => $dto->company_alias]);
    }

    #[Test]
    public function it_gets_customers_by_company_alias()
    {
        Customer::factory()->create(['company_alias' => 'Alpha Customer']);
        Customer::factory()->create(['company_alias' => 'Beta Customer']);
        Customer::factory()->create(['company_alias' => 'Gamma Customer']);

        $dto = CustomerRepositoryDTO::fromArray([
            'company_alias' => 'Alpha Customer',
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals('Alpha Customer', $courses->first()->company_alias);
    }

    #[Test]
    public function it_gets_customers_by_company_name()
    {
        Customer::factory()->create(['company_name' => 'Alpha Customer']);
        Customer::factory()->create(['company_name' => 'Beta Customer']);
        Customer::factory()->create(['company_name' => 'Gamma Customer']);

        $dto = CustomerRepositoryDTO::fromArray([
            'company_name' => 'Alpha Customer',
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals('Alpha Customer', $courses->first()->company_name);
    }

    #[Test]
    public function it_gets_customers_by_company_doc()
    {
        Customer::factory()->create(['company_doc' => 'Alpha Customer Doc']);
        Customer::factory()->create(['company_doc' => 'Beta Customer Doc']);
        Customer::factory()->create(['company_doc' => 'Gamma Customer Doc']);

        $dto = CustomerRepositoryDTO::fromArray([
            'company_doc' => 'Alpha Customer Doc',
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals('Alpha Customer Doc', $courses->first()->company_doc);
    }

    #[Test]
    public function it_gets_customers_by_one_tenant_id()
    {
        $tenant = Tenant::factory()->create();
        $customerFiltered = Customer::factory()->create(['tenant_id' => $tenant->id]);
        Customer::factory()->create();
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'tenant_id' => $tenant->id,
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals($customerFiltered->company_name, $courses->first()->company_name);
    }

    #[Test]
    public function it_gets_customers_by_multiple_tenant_id()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $customer1 = Customer::factory()->create(['tenant_id' => $tenant1->id]);
        $customer2 = Customer::factory()->create(['tenant_id' => $tenant2->id]);
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'tenant_id' => [$tenant1->id, $tenant2->id],
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals($customer1->company_name, $courses->first()->company_name);
        $this->assertEquals($customer2->company_name, $courses->last()->company_name);
    }

    #[Test]
    public function it_gets_customers_by_phone()
    {
        $phone = '11999999999';
        Customer::factory()->create();
        Customer::factory()->create(['phone' => $phone]);
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'phone' => $phone,
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals($phone, $courses->first()->phone);
    }

    #[Test]
    public function it_gets_customers_by_site()
    {
        $site = 'www.example.com';
        Customer::factory()->create();
        Customer::factory()->create(['site' => $site]);
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'site' => $site,
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals($site, $courses->first()->site);
    }

    #[Test]
    public function it_gets_customers_by_one_country_id()
    {
        $country = Country::factory()->create();
        Customer::factory()->create(['country_id' => $country->id]);
        Customer::factory()->create();
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'country_id' => $country->id,
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals($country->id, $courses->first()->country_id);
    }

    #[Test]
    public function it_gets_customers_by_multiple_country_id()
    {
        $country1 = Country::factory()->create();
        $country2 = Country::factory()->create();
        Customer::factory()->create(['country_id' => $country1->id]);
        Customer::factory()->create(['country_id' => $country2->id]);
        Customer::factory()->create();
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'country_id' => [$country1->id, $country2->id],
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(2, $courses->total());
        $this->assertCount(2, $courses->items());
        $this->assertEquals($country1->id, $courses->first()->country_id);
        $this->assertEquals($country2->id, $courses->last()->country_id);
    }

    #[Test]
    public function it_gets_customers_by_state()
    {
        $state = 'São Paulo';
        Customer::factory()->create();
        Customer::factory()->create(['state' => $state]);
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'state' => $state,
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals($state, $courses->first()->state);
    }

    #[Test]
    public function it_gets_customers_by_city()
    {
        $city = 'São Paulo';
        Customer::factory()->create();
        Customer::factory()->create(['city' => $city]);
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'city' => $city,
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals($city, $courses->first()->city);
    }

    #[Test]
    public function it_gets_customers_by_zipcode()
    {
        $zipcode = '00000-000';
        Customer::factory()->create();
        Customer::factory()->create(['zipcode' => $zipcode]);
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'zipcode' => $zipcode,
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals($zipcode, $courses->first()->zipcode);
    }

    #[Test]
    public function it_gets_customers_by_address()
    {
        $address = 'Rua Teste 123';
        Customer::factory()->create();
        Customer::factory()->create(['address' => $address]);
        Customer::factory()->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'address' => $address,
        ]);

        $courses = $this->repository->getCustomers($dto);

        $this->assertEquals(1, $courses->total());
        $this->assertCount(1, $courses->items());
        $this->assertEquals($address, $courses->first()->address);
    }

    #[Test]
    public function it_gets_customers_by_created_at()
    {
        Customer::factory()->create(['created_at' => '2026-01-01']);
        $customer1 = Customer::factory()->create(['created_at' => '2026-01-03']);
        $customer2 = Customer::factory()->create(['created_at' => '2026-01-05']);

        $dto = CustomerRepositoryDTO::fromArray([
            'created_at' => ['2026-01-03', '2026-01-06'],
        ]);

        $customers = $this->repository->getCustomers($dto);

        $this->assertEquals(2, $customers->total());
        $this->assertCount(2, $customers->items());
        $this->assertEquals($customer1->company_alias, $customers->first()->company_alias);
        $this->assertEquals($customer2->company_alias, $customers->last()->company_alias);
    }

    #[Test]
    public function it_gets_customers_by_updated_at()
    {
        Customer::factory()->create(['updated_at' => '2026-01-01']);
        $customer1 = Customer::factory()->create(['updated_at' => '2026-01-03']);
        $customer2 = Customer::factory()->create(['updated_at' => '2026-01-05']);

        $dto = CustomerRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-03', '2026-01-06'],
        ]);

        $customers = $this->repository->getCustomers($dto);

        $this->assertEquals(2, $customers->total());
        $this->assertCount(2, $customers->items());
        $this->assertEquals($customer1->company_alias, $customers->first()->company_alias);
        $this->assertEquals($customer2->company_alias, $customers->last()->company_alias);
    }

    #[Test]
    public function it_gets_all_customers_when_no_filter_with_paginate_set()
    {
        Customer::factory()->count(10)->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'perPage' => 5,
        ]);

        $customers = $this->repository->getCustomers($dto);

        $this->assertEquals(10, $customers->total());
        $this->assertCount(5, $customers->items());
    }

    #[Test]
    public function it_gets_all_customers_when_no_filter_with_no_paginate_set()
    {
        Customer::factory()->count(15)->create();

        $dto = CustomerRepositoryDTO::fromArray([]);

        $customers = $this->repository->getCustomers($dto);

        $this->assertEquals(15, $customers->total());
        $this->assertCount(10, $customers->items());
    }

    #[Test]
    public function it_gets_all_customers_when_perpage_is_all()
    {
        Customer::factory()->count(12)->create();

        $dto = CustomerRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getCustomers($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_customers_when_no_filter_with_order_column_and_order_direction_set()
    {
        $customer1 = Customer::factory()->create(['company_name' => 'CustomerC']);
        $customer2 = Customer::factory()->create(['company_name' => 'CustomerA']);
        $customer3 = Customer::factory()->create(['company_name' => 'CustomerB']);

        $dto = CustomerRepositoryDTO::fromArray([
            'orderColumn' => 'company_name',
            'orderDirection' => OrderDirection::DESC
        ]);

        $customers = $this->repository->getCustomers($dto);

        $this->assertEquals(3, $customers->total());
        $this->assertCount(3, $customers->items());
        $this->assertEquals($customer1->company_name, $customers[0]->company_name);
        $this->assertEquals($customer3->company_name, $customers[1]->company_name);
        $this->assertEquals($customer2->company_name, $customers[2]->company_name);
    }

    #[Test]
    public function it_gets_customer_by_id()
    {
        $customer = Customer::factory()->create(['company_alias' => 'Specific Customer']);

        $foundCustomer = $this->repository->getCustomerById($customer->id);

        $this->assertNotNull($foundCustomer);
        $this->assertEquals('Specific Customer', $foundCustomer->company_alias);
        $this->assertEquals($customer->id, $foundCustomer->id);
    }

    #[Test]
    public function it_updates_customer()
    {
        $customer = Customer::factory()->create([
            'company_alias' => 'Specific Customer',
            'company_name' => 'Specific Customer Name',
        ]);

        $dto = CustomerRepositoryDTO::fromArray([
            'tenant_id' => Tenant::factory()->create()->id,
            'company_alias' => 'Acme Nova Backend',
            'company_name' => 'Acme Corp',
            'company_doc' => 'ABC123',
            'phone' => '11999999999',
            'site' => 'www.example.com',
            'country_id' => Country::factory()->create()->id,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '00000-000',
            'address' => 'Rua Thales dos Santos Freire 565'
        ]);

        $updatedCourse = $this->repository->update($dto, $customer);

        $this->assertInstanceOf(Customer::class, $customer);
        $this->assertEquals($dto->tenant_id, $updatedCourse->tenant_id);
        $this->assertEquals($dto->company_alias, $updatedCourse->company_alias);
        $this->assertEquals($dto->company_name, $updatedCourse->company_name);
        $this->assertEquals($dto->company_doc, $updatedCourse->company_doc);
        $this->assertEquals($dto->phone, $updatedCourse->phone);
        $this->assertEquals($dto->site, $updatedCourse->site);
        $this->assertEquals($dto->country_id, $updatedCourse->country_id);
        $this->assertEquals($dto->state, $updatedCourse->state);
        $this->assertEquals($dto->city, $updatedCourse->city);
        $this->assertEquals($dto->address, $updatedCourse->address);
        $this->assertDatabaseHas('customers', [
            'id' => $updatedCourse->id,
            'company_alias' => $dto->company_alias
        ]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldTenant = Tenant::factory()->create();
        $newTenant = Tenant::factory()->create();

        $customer = Customer::factory()->create([
            'company_alias' => 'Original Name',
            'tenant_id' => $oldTenant->id
        ]);

        $dto = CustomerRepositoryDTO::fromArray([
            'company_alias' => 'Updated Name',
            'tenant_id' => $newTenant->id,
        ]);

        $updatedCustomer = $this->repository->update($dto, $customer);

        $this->assertEquals($dto->company_alias, $updatedCustomer->company_alias);
        $this->assertEquals($dto->tenant_id, $updatedCustomer->tenant_id);
    }

    #[Test]
    public function it_deletes_course()
    {
        $customer = Customer::factory()->create();
        $customerId = $customer->id;

        $this->repository->delete($customer);

        $this->assertSoftDeleted('customers', ['id' => $customerId]);
    }

}
