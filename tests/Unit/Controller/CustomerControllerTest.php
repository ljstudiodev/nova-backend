<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Http\Resources\CustomerResource;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Contracts\CustomerServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class CustomerControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_course_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();

        $tenant = Tenant::factory()->create();
        $country = Country::factory()->create();
        $customer = Customer::factory()->count(15)->create([
            'tenant_id' => $tenant->id,
            'country_id' => $country->id,
        ]);

        $paginated = new LengthAwarePaginator($customer->take(10), 10,10,1);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/customers/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'company_alias',
                    'company_name',
                    'company_doc',
                    'phone',
                    'site',
                    'address',
                    'country',
                    'state',
                    'city',
                    'zipcode',
                    'created_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $customer) {
            $this->assertIsInt($customer['id']);
            $this->assertIsString($customer['company_alias']);
            $this->assertIsString($customer['company_name']);
            $this->assertIsString($customer['company_doc']);
            $this->assertIsString($customer['phone']);
            $this->assertIsString($customer['site']);
            $this->assertIsString($customer['address']);
            $this->assertIsArray($customer['country']);
            $this->assertArrayHasKey('id', $customer['country']);
            $this->assertArrayHasKey('name', $customer['country']);
            $this->assertArrayHasKey('created_at', $customer['country']);
            $this->assertIsString($customer['state']);
            $this->assertIsString($customer['city']);
            $this->assertIsString($customer['zipcode']);
            $this->assertIsString($customer['created_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $customer = Customer::factory()->count(10)->create();

        $paginated = new LengthAwarePaginator($customer->take(8), 10,8,1);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson('/api/customers/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_customers_by_one_tenant_id()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();
        $customerFiltered = Customer::factory()->create(['tenant_id' => $tenant->id]);
        Customer::factory()->create();

        $paginated = new LengthAwarePaginator([$customerFiltered], 10,8,1);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson("/api/customers/list?tenant_id=$tenant->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($customerFiltered->id, $json[0]['id']);
    }

    #[Test]
    public function it_filters_customers_by_multiple_tenant_id()
    {
        $user = $this->authenticatedUser();
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $customer1 = Customer::factory()->create(['tenant_id' => $tenant1->id]);
        $customer2 = Customer::factory()->create(['tenant_id' => $tenant2->id]);
        Customer::factory()->create();

        $paginated = new LengthAwarePaginator([$customer1, $customer2], 10,8,1);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson("/api/customers/list?tenant_id[]=$tenant1->id&tenant_id[]=$tenant2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($customer1->id, $json[0]['id']);
        $this->assertEquals($customer2->id, $json[1]['id']);
    }

    #[Test]
    public function it_fails_filters_customers_by_tenant_id()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('list');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson("/api/customers/list?tenant_id=$tenant->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The tenant id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_customers_by_one_country_id()
    {
        $user = $this->authenticatedUser();
        $country = Country::factory()->create();
        $customerFiltered = Customer::factory()->create(['country_id' => $country->id]);
        Customer::factory()->create();

        $paginated = new LengthAwarePaginator([$customerFiltered], 10,8,1);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson("/api/customers/list?country_id=$country->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($customerFiltered->country->id, $json[0]['country']['id']);
    }

    #[Test]
    public function it_filters_customers_by_multiple_countries_id()
    {
        $user = $this->authenticatedUser();
        $country1 = Country::factory()->create();
        $country2 = Country::factory()->create();
        $customer1 = Customer::factory()->create(['country_id' => $country1->id]);
        $customer2 = Customer::factory()->create(['country_id' => $country2->id]);
        Customer::factory()->create();

        $paginated = new LengthAwarePaginator([$customer1, $customer2], 10,8,1);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson("/api/customers/list?country_id[]=$country1->id&country_id[]=$country2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($customer1->country->id, $json[0]['country']['id']);
        $this->assertEquals($customer2->country->id, $json[1]['country']['id']);
    }

    #[Test]
    public function it_fails_filters_customers_by_country_id()
    {
        $user = $this->authenticatedUser();
        $country = Country::factory()->create();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('list');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson("/api/customers/list?country_id=$country->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The country id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_customer_find_by_id()
    {
        $user = $this->authenticatedUser();
        $customer = Customer::factory()->create();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('show')
            ->once()
            ->andReturn($customer);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson("/api/customers/{$customer->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['company_alias']);
        $this->assertIsString($json['company_name']);
        $this->assertIsString($json['company_doc']);
        $this->assertIsString($json['phone']);
        $this->assertIsString($json['site']);
        $this->assertIsString($json['address']);
        $this->assertIsArray($json['country']);
        $this->assertArrayHasKey('id', $json['country']);
        $this->assertArrayHasKey('name', $json['country']);
        $this->assertArrayHasKey('created_at', $json['country']);
        $this->assertIsString($json['state']);
        $this->assertIsString($json['city']);
        $this->assertIsString($json['zipcode']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_returns_tenant_in_customer_find_by_id()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create(['name' => 'Acme Tenant']);
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('show')
            ->once()
            ->andReturn($customer);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->getJson("/api/customers/{$customer->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertArrayHasKey('tenant', $json);
        $this->assertEquals($tenant->id, $json['tenant']['id']);
        $this->assertEquals($tenant->name, $json['tenant']['name']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_customer_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/customers/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_customer_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create(['id' => 1]);
        $country = Country::factory()->create(['id' => 1]);
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'country_id' => $country->id,
        ]);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('create')
            ->once()
            ->andReturn($customer);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->postJson('/api/customers/create', [
            'tenant_id' => $tenant->id,
            'company_alias' => 'Acme',
            'company_name' => 'Acme Corp',
            'company_doc' => "abc123",
            'phone' => '1122222222',
            'site' => 'www.example.com',
            'country_id' => $country->id,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '00000-000',
            'address' => 'Rua teste 123',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'company_alias',
                'company_name',
                'company_doc',
                'phone',
                'site',
                'address',
                'country',
                'state',
                'city',
                'zipcode',
                'created_at',
            ]
        ]);
        $response->assertJsonFragment(['company_alias' => $customer->company_alias]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['company_alias']);
        $this->assertIsString($json['company_name']);
        $this->assertIsString($json['company_doc']);
        $this->assertIsString($json['phone']);
        $this->assertIsString($json['site']);
        $this->assertIsString($json['address']);
        $this->assertIsArray($json['country']);
        $this->assertArrayHasKey('id', $json['country']);
        $this->assertArrayHasKey('name', $json['country']);
        $this->assertArrayHasKey('created_at', $json['country']);
        $this->assertIsString($json['state']);
        $this->assertIsString($json['city']);
        $this->assertIsString($json['zipcode']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_validates_required_fields()
    {
        $user = $this->authenticatedUser();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('create');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->postJson('/api/customers/create', [
            'tenant_id' => 1,
            'phone' => '1122222222',
            'site' => 'www.example.com',
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '00000-000',
            'address' => 'Rua teste 123',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_tenant_not_exists_create()
    {
        Tenant::factory()->create(['id' => 1]);
        Country::factory()->create(['id' => 1]);
        $user = $this->authenticatedUser();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('create');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->postJson('/api/customers/create', [
            'tenant_id' => 2,
            'company_alias' => 'Acme',
            'company_name' => 'Acme Corp',
            'company_doc' => "abc123",
            'phone' => '1122222222',
            'site' => 'www.example.com',
            'country_id' => 1,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '00000-000',
            'address' => 'Rua teste 123',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('tenant_id'), $json['message']);
    }

    #[Test]
    public function it_validates_country_not_exists_create()
    {
        Tenant::factory()->create(['id' => 1]);
        Country::factory()->create(['id' => 1]);

        $user = $this->authenticatedUser();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('create');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->postJson('/api/customers/create', [
            'tenant_id' => 1,
            'company_alias' => 'Acme',
            'company_name' => 'Acme Corp',
            'company_doc' => "abc123",
            'phone' => '1122222222',
            'site' => 'www.example.com',
            'country_id' => 2,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '00000-000',
            'address' => 'Rua teste 123',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('country_id'), $json['message']);
    }

    #[Test]
    public function it_validates_company_doc_already_exists_create(){
        $user = $this->authenticatedUser();

        Tenant::factory()->create(['id' => 1]);
        Country::factory()->create(['id' => 1]);
        Customer::factory()->create(['company_doc' => 'abc123']);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('create');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->postJson('/api/customers/create', [
            'tenant_id' => 1,
            'company_alias' => 'Acme',
            'company_name' => 'Acme Corp',
            'company_doc' => "abc123",
            'phone' => '1122222222',
            'site' => 'www.example.com',
            'country_id' => 1,
            'state' => 'São Paulo',
            'city' => 'Cidade Exemplo',
            'zipcode' => '00000-000',
            'address' => 'Rua teste 123',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('company_doc'), $json['message']);
    }

    #[Test]
    public function it_updates_customer_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $customer = Customer::factory()->create();
        $customer->company_alias = 'Customer Update';
        $customer->company_doc = 'def456';

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('update')
            ->once()
            ->andReturn($customer);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/customers/{$customer->id}", [
            'company_alias' => 'Customer Update',
            'company_doc' => 'def456'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'company_alias',
                'company_name',
                'company_doc',
                'phone',
                'site',
                'address',
                'country',
                'state',
                'city',
                'zipcode',
                'created_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Customer Update', $json['company_alias']);
        $this->assertEquals('def456', $json['company_doc']);
    }

    #[Test]
    public function it_prohibits_tenant_id_on_update()
    {
        $tenant = Tenant::factory()->create(['id' => 1]);
        $customer = Customer::factory()->create([
            'id' => 1,
            'tenant_id' => $tenant->id,
        ]);
        $user = $this->authenticatedUser();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('update');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->patchJson("/api/customers/{$customer->id}", [
            'tenant_id' => $tenant->id
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->missingFieldMessage('tenant_id'), $json['message']);
    }

    #[Test]
    public function it_validates_country_not_exists_update()
    {
        $country = Country::factory()->create([
            'id' => 1,
        ]);
        $customer = Customer::factory()->create([
            'country_id' => $country->id
        ]);

        $user = $this->authenticatedUser();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('update');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->patchJson("/api/customers/{$customer->id}", [
            'country_id' => 2
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('country_id'), $json['message']);
    }

    #[Test]
    public function it_validates_company_doc_already_exists_update(){
        $user = $this->authenticatedUser();

        Customer::factory()->create(['company_doc' => 'abc123']);
        $customer = Customer::factory()->create(['company_doc' => 'def456']);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('update');

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->patchJson("/api/customers/{$customer->id}", [
            'company_doc' => "abc123",
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('company_doc'), $json['message']);
    }

    #[Test]
    public function it_ignores_it_own_company_doc_and_updates()
    {
        $user = $this->authenticatedUser();

        $customer = Customer::factory()->create([
            'company_doc' => 'def456',
            'company_alias' => "Old Customer"
        ]);

        $customer->company_alias = 'Update Customer';

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('update')
            ->once()
            ->andReturn($customer);

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->patchJson("/api/customers/{$customer->id}", [
            'company_doc' => "def456",
            'company_alias' => "Update Customer"
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonFragment(['company_alias' => 'Update Customer']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals('Update Customer', $json['company_alias']);
    }


    #[Test]
    public function it_deletes_customer_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $customer = Customer::factory()->create();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('delete')->once();

        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($user)->deleteJson("/api/customers/{$customer->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_injects_tenant_id_for_director_on_list()
    {
        $tenant   = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $tenant->id;
        $director->save();

        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $paginated = new LengthAwarePaginator([$customer], 1, 10, 1);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $this->withoutExceptionHandling();
        // Director não precisa enviar tenant_id — prepareForValidation injeta Auth::user()->tenant_id
        $response = $this->actingAs($director)->getJson('/api/customers/list', [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($customer->id, $json[0]['id']);
    }

    #[Test]
    public function it_does_not_inject_tenant_id_for_non_director_on_list()
    {
        $tenant    = Tenant::factory()->create();
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $customer  = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $paginated = new LengthAwarePaginator([$customer], 1, 10, 1);

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $this->withoutExceptionHandling();
        // Developer envia tenant_id explicitamente — sem merge, valor é respeitado
        $response = $this->actingAs($developer)->getJson("/api/customers/list?tenant_id={$tenant->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($customer->id, $json[0]['id']);
    }

    #[Test]
    public function it_returns_404_when_customer_does_not_exist_on_update()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->patchJson('/api/customers/99999', [
            'name'      => 'Any Name',
            'tenant_id' => Tenant::factory()->create()->id,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_allows_update_for_authorized_role()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $customer  = Customer::factory()->create();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('update')->once()->andReturn($customer);
        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($developer)->patchJson("/api/customers/{$customer->id}", [
            'name'      => 'Updated Name',
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_denies_update_for_unauthorized_role()
    {
        $student  = $this->authenticatedUser(RoleNames::STUDENT->value);
        $customer = Customer::factory()->create();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('update');
        $this->app->instance(CustomerServiceInterface::class, $customerService);

        // Student → CustomerPolicy::update retorna false → 403
        $response = $this->actingAs($student)->patchJson("/api/customers/{$customer->id}", [
            'name'      => 'Updated Name',
            'tenant_id' => $customer->tenant_id,
        ], [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_returns_404_when_customer_does_not_exist_on_delete()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->deleteJson('/api/customers/99999', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_allows_delete_for_authorized_role()
    {
        $developer = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $customer  = Customer::factory()->create();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldReceive('delete')->once();
        $this->app->instance(CustomerServiceInterface::class, $customerService);

        $response = $this->actingAs($developer)->deleteJson("/api/customers/{$customer->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
    }

    #[Test]
    public function it_denies_delete_for_unauthorized_role()
    {
        $manager  = $this->authenticatedUser(RoleNames::MANAGER->value);
        $customer = Customer::factory()->create();

        $customerService = Mockery::mock(CustomerServiceInterface::class);
        $customerService->shouldNotReceive('delete');
        $this->app->instance(CustomerServiceInterface::class, $customerService);

        // Manager → CustomerPolicy::delete retorna false → 403
        $response = $this->actingAs($manager)->deleteJson("/api/customers/{$customer->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/customers/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/customers/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/customers/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/customers/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }
}
