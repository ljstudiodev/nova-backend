<?php

namespace Service;

use App\DTO\Service\CustomerServiceDTO;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Tenant;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Services\Implementation\CustomerService;
use App\Validators\CustomerValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CustomerServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_customers_list_and_default_paginate_qtd()
    {
        $tenant = Tenant::factory()->create();
        $country = Country::factory()->create();
        $customer = Customer::factory()->count(15)->create([
            'tenant_id' => $tenant->id,
            'country_id' => $country->id,
        ]);
        $paginated = new LengthAwarePaginator($customer->take(10), 10,10,1);

        $dto = CustomerServiceDTO::fromArray([
            'tenant_id' => $tenant->id,
            'country_id' => $country->id
        ]);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $service = new CustomerService($customerRepository, new CustomerValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($customer[$key]->id, $data->id);
            $this->assertEquals($customer[$key]->company_alias, $data->company_alias);
            $this->assertEquals($customer[$key]->company_name, $data->company_name);
            $this->assertEquals($customer[$key]->company_doc, $data->company_doc);
            $this->assertEquals($customer[$key]->phone, $data->phone);
            $this->assertEquals($customer[$key]->site, $data->site);
            $this->assertEquals($customer[$key]->address, $data->address);
            $this->assertEquals($customer[$key]->state, $data->state);
            $this->assertEquals($customer[$key]->city, $data->city);
            $this->assertEquals($customer[$key]->zipcode, $data->zipcode);
            $this->assertEquals($customer[$key]->created_at, $data->created_at);
            $this->assertInstanceOf(Tenant::class, $data->tenant);
            $this->assertEquals($customer[$key]->tenant->id, $data->tenant->id);
            $this->assertEquals($customer[$key]->tenant->name, $data->tenant->name);
            $this->assertEquals($customer[$key]->tenant->created_at, $data->tenant->created_at);
            $this->assertInstanceOf(Country::class, $data->country);
            $this->assertEquals($customer[$key]->country->id, $data->country->id);
            $this->assertEquals($customer[$key]->country->name, $data->country->name);
            $this->assertEquals($customer[$key]->country->created_at, $data->country->created_at);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $customer = Customer::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($customer->take(8), 10,8,1);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $dto = CustomerServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_customers_by_one_tenant_id_list()
    {
        $tenant = Tenant::factory()->create();
        $customerFiltered = Customer::factory()->create(['tenant_id' => $tenant->id]);
        Customer::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$customerFiltered]), 10,8,1);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $dto = CustomerServiceDTO::fromArray([
            'tenant_id' => $tenant->id
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($customerFiltered->tenant->id, $result->items()[0]->tenant->id);
    }

    #[Test]
    public function it_filters_customers_by_multiple_tenant_id_list()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $customer1 = Customer::factory()->create(['tenant_id' => $tenant1->id]);
        $customer2 = Customer::factory()->create(['tenant_id' => $tenant2->id]);
        Customer::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$customer1, $customer2]), 10,8,1);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $dto = CustomerServiceDTO::fromArray([
            'tenant_id' => [$tenant1->id, $tenant2->id],
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($customer1->tenant->id, $result->items()[0]->tenant->id);
        $this->assertEquals($customer2->tenant->id, $result->items()[1]->tenant->id);
    }

    #[Test]
    public function it_fails_filters_customers_by_tenant_id_list()
    {
        $tenant = Tenant::factory()->create();

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldNotReceive('getCustomers');

        $dto = CustomerServiceDTO::fromArray([
            'tenant_id' => [$tenant->name]
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The tenant id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_customers_by_one_country_id_list()
    {
        $country = Country::factory()->create();
        $customerFiltered = Customer::factory()->create(['country_id' => $country->id]);
        Customer::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$customerFiltered]), 10,8,1);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $dto = CustomerServiceDTO::fromArray([
            'country_id' => $country->id
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($customerFiltered->country->id, $result->items()[0]->country->id);
    }

    #[Test]
    public function it_filters_customers_by_multiple_country_id_list()
    {
        $country1 = Country::factory()->create();
        $country2 = Country::factory()->create();
        $customer1 = Customer::factory()->create(['country_id' => $country1->id]);
        $customer2 = Customer::factory()->create(['country_id' => $country2->id]);
        Customer::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$customer1, $customer2]), 10,8,1);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $dto = CustomerServiceDTO::fromArray([
            'country_id' => [$country1->id, $country2->id],
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($customer1->country->id, $result->items()[0]->country->id);
        $this->assertEquals($customer2->country->id, $result->items()[1]->country->id);
    }

    #[Test]
    public function it_fails_filters_customers_by_country_id_list()
    {
        $country = Tenant::factory()->create();

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldNotReceive('getCustomers');

        $dto = CustomerServiceDTO::fromArray([
            'country_id' => [$country->name]
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The country id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_customer_find_by_id()
    {
        $tenant = Tenant::factory()->create();
        $country = Country::factory()->create();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'country_id' => $country->id,
        ]);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomerById')
            ->once()
            ->andReturn($customer);

        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $service = new CustomerService($customerRepository, new CustomerValidator());
        $data = $service->show($customer->id);

        $this->assertEquals($customer->id, $data->id);
        $this->assertEquals($customer->company_alias, $data->company_alias);
        $this->assertEquals($customer->company_name, $data->company_name);
        $this->assertEquals($customer->company_doc, $data->company_doc);
        $this->assertEquals($customer->phone, $data->phone);
        $this->assertEquals($customer->site, $data->site);
        $this->assertEquals($customer->address, $data->address);
        $this->assertEquals($customer->state, $data->state);
        $this->assertEquals($customer->city, $data->city);
        $this->assertEquals($customer->zipcode, $data->zipcode);
        $this->assertEquals($customer->created_at, $data->created_at);
        $this->assertInstanceOf(Tenant::class, $data->tenant);
        $this->assertEquals($customer->tenant->id, $data->tenant->id);
        $this->assertEquals($customer->tenant->name, $data->tenant->name);
        $this->assertEquals($customer->tenant->created_at, $data->tenant->created_at);
        $this->assertInstanceOf(Country::class, $data->country);
        $this->assertEquals($customer->country->id, $data->country->id);
        $this->assertEquals($customer->country->name, $data->country->name);
        $this->assertEquals($customer->country->created_at, $data->country->created_at);
    }

    #[Test]
    public function it_returns_for_non_existent_customer_find_by_id()
    {
        $randomId = random_int(2,10);
        Customer::factory()->create(['id' => 1]);
        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomerById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_customer_and_returns_correct_structure()
    {
        $tenant = Tenant::factory()->create();
        $country = Country::factory()->create();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'country_id' =>     $country->id,
        ]);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('create')
            ->once()
            ->andReturn($customer);
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $dto = CustomerServiceDTO::fromArray([
            'tenant_id' => $tenant->id,
            'company_alias' => 'Alpha Customer',
            'company_name' => 'Alpha Customer Name',
            'company_doc' => 'ABC123',
            'phone' => '123456789',
            'site' => 'www.teste.com',
            'country_id' => $country->id,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '12345',
            'address' => 'Rua teste 123'
        ]);
        $data = $service->create($dto);

        $this->assertEquals($customer->id, $data->id);
        $this->assertEquals($customer->company_alias, $data->company_alias);
        $this->assertEquals($customer->company_name, $data->company_name);
        $this->assertEquals($customer->company_doc, $data->company_doc);
        $this->assertEquals($customer->phone, $data->phone);
        $this->assertEquals($customer->site, $data->site);
        $this->assertEquals($customer->address, $data->address);
        $this->assertEquals($customer->state, $data->state);
        $this->assertEquals($customer->city, $data->city);
        $this->assertEquals($customer->zipcode, $data->zipcode);
        $this->assertEquals($customer->created_at, $data->created_at);
        $this->assertInstanceOf(Tenant::class, $data->tenant);
        $this->assertEquals($customer->tenant->id, $data->tenant->id);
        $this->assertEquals($customer->tenant->name, $data->tenant->name);
        $this->assertEquals($customer->tenant->created_at, $data->tenant->created_at);
        $this->assertInstanceOf(Country::class, $data->country);
        $this->assertEquals($customer->country->id, $data->country->id);
        $this->assertEquals($customer->country->name, $data->country->name);
        $this->assertEquals($customer->country->created_at, $data->country->created_at);
    }

    #[Test]
    public function it_validates_if_country_exists_on_create()
    {
        $randomId = random_int(2,10);

        Country::factory()->create(['id' => 1]);
        Customer::factory()->create([
            'country_id' => $randomId,
        ]);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldNotReceive('create');
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $dto = CustomerServiceDTO::fromArray([
            'company_alias' => 'Alpha Customer',
            'company_name' => 'Alpha Customer Name',
            'company_doc' => 'ABC123',
            'phone' => '123456789',
            'site' => 'www.teste.com',
            'country_id' => $randomId,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '12345',
            'address' => 'Rua teste 123'
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_if_tenant_exists_on_create()
    {
        $randomId = random_int(2,10);

        $tenant = Tenant::factory()->create(['id' => 1]);
        $country = Country::factory()->create();
        Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'country_id' => $country->id,
        ]);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldNotReceive('create');

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $dto = CustomerServiceDTO::fromArray([
            'tenant_id' => $randomId,
            'company_alias' => 'Alpha Customer',
            'company_name' => 'Alpha Customer Name',
            'company_doc' => 'ABC123',
            'phone' => '123456789',
            'site' => 'www.teste.com',
            'country_id' => $country->id,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '12345',
            'address' => 'Rua teste 123'
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_company_doc_already_exists_create()
    {
        $country = Country::factory()->create();
        Customer::factory()->create([
            'country_id' => $country->id,
            'company_doc' => 'ABC123'
        ]);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldNotReceive('create');


        $service = new CustomerService($customerRepository, new CustomerValidator());

        $dto = CustomerServiceDTO::fromArray([
            'company_alias' => 'Alpha Customer',
            'company_name' => 'Alpha Customer Name',
            'company_doc' => 'ABC123',
            'phone' => '123456789',
            'site' => 'www.teste.com',
            'country_id' => $country->id,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '12345',
            'address' => 'Rua teste 123'
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_customer_and_returns_correct_structure()
    {
        $tenant = Tenant::factory()->create();
        $country = Country::factory()->create();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'country_id' =>     $country->id,
        ]);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('getCustomerById')
            ->once()
            ->andReturn($customer);
        $customerRepository->shouldReceive('update')
            ->once()
            ->andReturn($customer);
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $dto = CustomerServiceDTO::fromArray([
            'company_alias' => 'Alpha Customer',
            'company_name' => 'Alpha Customer Name',
            'company_doc' => 'ABC123',
            'phone' => '123456789',
            'site' => 'www.teste.com',
            'country_id' => $country->id,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '12345',
            'address' => 'Rua teste 123'
        ]);

        $data = $service->update($dto, $customer->id);

        $this->assertEquals($customer->id, $data->id);
        $this->assertEquals($customer->company_alias, $data->company_alias);
        $this->assertEquals($customer->company_name, $data->company_name);
        $this->assertEquals($customer->company_doc, $data->company_doc);
        $this->assertEquals($customer->phone, $data->phone);
        $this->assertEquals($customer->site, $data->site);
        $this->assertEquals($customer->address, $data->address);
        $this->assertEquals($customer->state, $data->state);
        $this->assertEquals($customer->city, $data->city);
        $this->assertEquals($customer->zipcode, $data->zipcode);
        $this->assertEquals($customer->created_at, $data->created_at);
        $this->assertInstanceOf(Tenant::class, $data->tenant);
        $this->assertEquals($customer->tenant->id, $data->tenant->id);
        $this->assertEquals($customer->tenant->name, $data->tenant->name);
        $this->assertEquals($customer->tenant->created_at, $data->tenant->created_at);
        $this->assertInstanceOf(Country::class, $data->country);
        $this->assertEquals($customer->country->id, $data->country->id);
        $this->assertEquals($customer->country->name, $data->country->name);
        $this->assertEquals($customer->country->created_at, $data->country->created_at);
    }

    #[Test]
    public function it_prohibits_tenant_id_on_update()
    {
        $randomId = 1;

        Tenant::factory()->create(['id' => 1]);
        $customer = Customer::factory()->create([
            'id' => 1,
            'tenant_id' => 1,
        ]);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldNotReceive('update');

        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $dto = CustomerServiceDTO::fromArray([
            'tenant_id' => $randomId,
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $this->expectException(ValidationException::class);
        $service->update($dto, $customer->id);
    }

    #[Test]
    public function it_validates_country_not_exists_update()
    {
        $randomId = random_int(3,10);

        Country::factory()->create(['id' => 1]);
        $customer = Customer::factory()->create();

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldNotReceive('update');
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $dto = CustomerServiceDTO::fromArray([
            'country_id' => $randomId,
        ]);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $this->expectException(ValidationException::class);
        $service->update($dto, $customer->id);
    }

    #[Test]
    public function it_validates_company_doc_already_exists_update()
    {
        $customer_doc = 'ABC123';
        Customer::factory()->create(['company_doc' => $customer_doc]);
        $customer = Customer::factory()->create(['company_doc' => 'New Doc']);

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldNotReceive('update');
        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $service = new CustomerService($customerRepository, new CustomerValidator());

        $dto = CustomerServiceDTO::fromArray([
            'company_doc' => $customer_doc,
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $customer->id);
    }

    #[Test]
    public function it_deletes_customer()
    {
        $customer = Customer::factory()->create();

        $customerRepository = Mockery::mock(CustomerRepositoryInterface::class);
        $customerRepository->shouldReceive('delete')
            ->once();
        $customerRepository->shouldReceive('getCustomerById')
            ->once()
            ->andReturn($customer);

        $this->app->instance(CustomerRepositoryInterface::class, $customerRepository);

        $service = new CustomerService($customerRepository, new CustomerValidator());


        $service->delete($customer->id);
    }

}
