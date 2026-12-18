<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Achievement;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Entity;
use App\Models\Group;
use App\Models\Tenant;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use App\Models\UserWishList;
use App\Services\Contracts\User\UserServiceInterface;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_user_list_and_default_paginate_qtd()
    {
        $userAuth = $this->authenticatedUser();

        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
        ]);
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $course1 = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $course2 = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $group1 = Group::Factory()->create();
        $group2 = Group::Factory()->create();
        $group3 = Group::Factory()->create();

        $achievement1 = Achievement::factory()->create();
        $achievement2 = Achievement::factory()->create();

        $users = User::factory()->count(15)->create([
            'customer_id' => $customer->id,
        ]);
        $users->each(function ($user) use ($group1, $group2, $group3, $course1, $course2, $achievement1, $achievement2) {
            $user->groups()->sync([
                $group1->id,
                $group2->id,
                $group3->id,
            ]);

            $user->courses()->sync([
                $course1->id,
                $course2->id,
            ]);

            $user->achievements()->sync([
                $achievement1->id,
                $achievement2->id,
            ]);

            $user->assignRole(RoleNames::ADMIN);
        });
        $paginated = new LengthAwarePaginator($users->take(10), 10, 10, 1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($userAuth)->getJson('/api/users/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'email',
                    'user_doc',
                    'customer',
                    'phone',
                    'roles',
                    'groups',
                    'courses',
                    'achievements',
                    'trails',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $user) {
            $this->assertIsInt($user['id']);
            $this->assertIsString($user['name']);
            $this->assertIsString($user['email']);
            $this->assertIsString($user['user_doc']);
            $this->assertIsString($user['phone']);
            $this->assertIsString($user['created_at']);
            $this->assertIsString($user['updated_at']);

            $this->assertIsArray($user['customer']);
            $this->assertArrayHasKey('id', $user['customer']);
            $this->assertArrayHasKey('company_alias', $user['customer']);
            $this->assertArrayHasKey('company_name', $user['customer']);
            $this->assertArrayHasKey('company_doc', $user['customer']);
            $this->assertArrayHasKey('phone', $user['customer']);
            $this->assertArrayHasKey('site', $user['customer']);
            $this->assertArrayHasKey('address', $user['customer']);
            $this->assertArrayHasKey('country_id', $user['customer']);
            $this->assertArrayHasKey('state', $user['customer']);
            $this->assertArrayHasKey('city', $user['customer']);
            $this->assertArrayHasKey('zipcode', $user['customer']);
            $this->assertArrayHasKey('created_at', $user['customer']);

            $this->assertIsArray($user['roles']);
            foreach ($user['roles'] as $role) {
                $this->assertArrayHasKey('id', $role);
                $this->assertArrayHasKey('name', $role);
                $this->assertArrayHasKey('guard_name', $role);
                $this->assertArrayHasKey('created_at', $role);
            }

            $this->assertIsArray($user['groups']);
            foreach ($user['groups'] as $group) {
                $this->assertArrayHasKey('id', $group);
                $this->assertArrayHasKey('name', $group);
                $this->assertArrayHasKey('created_at', $group);
            }

            $this->assertIsArray($user['courses']);
            foreach ($user['courses'] as $course) {
                $this->assertArrayHasKey('id', $course);
                $this->assertArrayHasKey('name', $course);
                $this->assertArrayHasKey('price', $course);
                $this->assertArrayHasKey('vendor_id', $course);
                $this->assertArrayHasKey('is_completed', $course);
                $this->assertArrayHasKey('created_at', $course);
                $this->assertArrayHasKey('updated_at', $course);
            }

            $this->assertIsArray($user['achievements']);
            foreach ($user['achievements'] as $achievement) {
                $this->assertArrayHasKey('id', $achievement);
                $this->assertArrayHasKey('name', $achievement);
                $this->assertArrayHasKey('family_key', $achievement);
                $this->assertArrayHasKey('level', $achievement);
                $this->assertArrayHasKey('icon_key', $achievement);
                $this->assertArrayHasKey('background_color', $achievement);
                $this->assertArrayHasKey('is_active', $achievement);
                $this->assertArrayHasKey('description', $achievement);
                $this->assertArrayHasKey('created_at', $achievement);
                $this->assertArrayHasKey('updated_at', $achievement);
            }

            $this->assertIsArray($user['trails']);
            foreach ($user['trails'] as $trail) {
                $this->assertArrayHasKey('id', $trail);
                $this->assertArrayHasKey('name', $trail);
                $this->assertArrayHasKey('courses', $trail);
                $this->assertArrayHasKey('created_at', $trail);
                $this->assertArrayHasKey('updated_at', $trail);
            }

            $this->assertIsArray($user['trails']);
            foreach ($user['trails'] as $trail) {
                $this->assertArrayHasKey('id', $trail);
                $this->assertArrayHasKey('name', $trail);
                $this->assertArrayHasKey('courses', $trail);
                $this->assertArrayHasKey('created_at', $trail);
                $this->assertArrayHasKey('updated_at', $trail);
            }
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $userMocked = User::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($userMocked->take(8), 10, 8, 1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/users/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_allows_trainer_to_list_users_and_forces_instructor_id_to_own_id(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->instructor_id === $trainer->id)
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        // Trainer não consegue enviar instructor_id de outro usuário — prepareForValidation
        // sempre injeta o próprio id, ignorando qualquer valor enviado.
        $response = $this->actingAs($trainer)->getJson('/api/users/list?instructor_id=999', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
    }

    #[Test]
    public function it_prohibits_instructor_id_for_non_trainer_on_list(): void
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('list');

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($manager)->getJson('/api/users/list?instructor_id=1', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals('The instructor id field is prohibited.', $response->json()['data']['message']);
    }

    #[Test]
    public function it_filters_users_by_one_customer_id_list()
    {
        $user = $this->authenticatedUser();
        $customer = Customer::factory()->create();
        $userFiltered = User::factory()->create(['customer_id' => $customer->id]);
        User::factory()->create(['name' => 'Beta User']);

        $paginated = new LengthAwarePaginator([$userFiltered], 10,8,1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?customer_id=$customer->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($userFiltered->customer->id, $json[0]['customer']['id']);
    }

    #[Test]
    public function it_filters_users_by_multiple_customer_id_list()
    {
        $user = $this->authenticatedUser();
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        $user1 = User::factory()->create(['customer_id' => $customer1->id]);
        $user2 = User::factory()->create(['customer_id' => $customer2->id]);
        User::factory()->create(['name' => 'Beta User']);

        $paginated = new LengthAwarePaginator([$user1, $user2], 10,8,1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?customer_id[]=$customer1->id&customer_id[]=$customer2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($user1->customer->id, $json[0]['customer']['id']);
        $this->assertEquals($user2->customer->id, $json[1]['customer']['id']);
    }

    #[Test]
    public function it_fails_filters_users_by_customer_id_list()
    {
        $user = $this->authenticatedUser();
        $customer = Customer::factory()->create();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('list');

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?customer_id=$customer->company_alias&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The customer id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_users_by_one_role_name_list()
    {
        $user = $this->authenticatedUser();
        $role = RoleNames::STUDENT->value;
        $userFiltered = User::factory()->create();
        $userFiltered->assignRole($role);
        User::factory()->create();

        $paginated = new LengthAwarePaginator([$userFiltered], 10,8,1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?role=$role&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($userFiltered->roles->first()->id, $json[0]['roles'][0]['id']);
    }

    #[Test]
    public function it_filters_users_by_multiple_role_name_list()
    {
        $user = $this->authenticatedUser();
        $role1 = RoleNames::STUDENT->value;
        $role2 = RoleNames::TRAINER->value;
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        User::factory()->create();
        $user1->assignRole($role1);
        $user2->assignRole($role2);

        $paginated = new LengthAwarePaginator([$user1, $user2], 10,8,1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?role[]=$role1&role[]=$role2&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($user1->roles->first()->id, $json[0]['roles'][0]['id']);
        $this->assertEquals($user2->roles->last()->id, $json[1]['roles'][0]['id']);
    }

    #[Test]
    public function it_fails_filters_users_by_role_name_list()
    {
        $user = $this->authenticatedUser();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('list');

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?role=not_role&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The role must be an user role or an array of role names.');
    }

    #[Test]
    public function it_filters_users_by_one_group_id_list()
    {
        $user = $this->authenticatedUser();
        $group = Group::factory()->create();
        $userFiltered = User::factory()->create();
        $userFiltered->groups()->attach($group->id);
        User::factory()->create(['name' => 'Beta User']);

        $paginated = new LengthAwarePaginator([$userFiltered], 10,8,1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?groups=$group->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($userFiltered->groups->first()->id, $json[0]['groups'][0]['id']);
    }

    #[Test]
    public function it_filters_users_by_multiple_group_id_list()
    {
        $user = $this->authenticatedUser();
        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        User::factory()->create(['name' => 'Beta User']);

        $user1->groups()->attach($group1->id);
        $user2->groups()->attach($group2->id);

        $paginated = new LengthAwarePaginator([$user1, $user2], 10,8,1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?groups[]=$group1->id&groups[]=$group2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($user1->groups->first()->id, $json[0]['groups'][0]['id']);
        $this->assertEquals($user2->groups->first()->id, $json[1]['groups'][0]['id']);
    }

    #[Test]
    public function it_fails_filters_users_by_group_id_list()
    {
        $user = $this->authenticatedUser();
        $group = Group::factory()->create();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('list');

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?groups=$group->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The groups must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_users_by_one_course_id_list()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $userFiltered = User::factory()->create();
        $userFiltered->courses()->attach($course->id);
        User::factory()->create(['name' => 'Beta User']);

        $paginated = new LengthAwarePaginator([$userFiltered], 10,8,1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?courses=$course->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($userFiltered->courses->first()->id, $json[0]['courses'][0]['id']);
    }

    #[Test]
    public function it_filters_users_by_multiple_course_id_list()
    {
        $user = $this->authenticatedUser();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        User::factory()->create(['name' => 'Beta User']);

        $user1->courses()->attach($course1->id);
        $user2->courses()->attach($course2->id);

        $paginated = new LengthAwarePaginator([$user1, $user2], 10,8,1);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?courses[]=$course1->id&courses[]=$course2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($user1->courses->first()->id, $json[0]['courses'][0]['id']);
        $this->assertEquals($user2->courses->first()->id, $json[1]['courses'][0]['id']);
    }

    #[Test]
    public function it_fails_filters_users_by_course_id_list()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('list');

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/list?courses=$course->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The courses must be an integer or an array of integers.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_user_find_by_id()
    {
        $user = $this->authenticatedUser();

        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
        ]);
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $course1 = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $course2 = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $group1 = Group::Factory()->create();
        $group2 = Group::Factory()->create();
        $group3 = Group::Factory()->create();
        $userMocked = User::factory()->create([
            'customer_id' => $customer->id,
        ]);
        $userMocked->groups()->sync([
            $group1->id,
            $group2->id,
            $group3->id,
        ]);

        $userMocked->courses()->sync([
            $course1->id,
            $course2->id,
        ]);
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('show')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson("/api/users/{$userMocked->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
                'user_doc',
                'customer',
                'phone',
                'roles',
                'groups',
                'courses',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['email']);
        $this->assertIsString($json['user_doc']);
        $this->assertIsString($json['phone']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);

        $this->assertIsArray($json['customer']);
        $this->assertArrayHasKey('id', $json['customer']);
        $this->assertArrayHasKey('company_alias', $json['customer']);
        $this->assertArrayHasKey('company_name', $json['customer']);
        $this->assertArrayHasKey('company_doc', $json['customer']);
        $this->assertArrayHasKey('phone', $json['customer']);
        $this->assertArrayHasKey('site', $json['customer']);
        $this->assertArrayHasKey('address', $json['customer']);
        $this->assertArrayHasKey('country_id', $json['customer']);
        $this->assertArrayHasKey('state', $json['customer']);
        $this->assertArrayHasKey('city', $json['customer']);
        $this->assertArrayHasKey('zipcode', $json['customer']);
        $this->assertArrayHasKey('created_at', $json['customer']);

        $this->assertIsArray($json['roles']);
        foreach ($json['roles'] as $role) {
            $this->assertArrayHasKey('id', $role);
            $this->assertArrayHasKey('name', $role);
            $this->assertArrayHasKey('guard_name', $role);
            $this->assertArrayHasKey('created_at', $role);
        }

        $this->assertIsArray($json['groups']);
        foreach ($json['groups'] as $group) {
            $this->assertArrayHasKey('id', $group);
            $this->assertArrayHasKey('name', $group);
            $this->assertArrayHasKey('created_at', $group);
        }

        $this->assertIsArray($json['courses']);
        foreach ($json['courses'] as $course) {
            $this->assertArrayHasKey('id', $course);
            $this->assertArrayHasKey('name', $course);
            $this->assertArrayHasKey('price', $course);
            $this->assertArrayHasKey('vendor_id', $course);
            $this->assertArrayHasKey('is_completed', $course);
            $this->assertArrayHasKey('created_at', $course);
            $this->assertArrayHasKey('updated_at', $course);
        }
    }

    #[Test]
    public function it_returns_404_for_non_existent_user_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson('/api/users/9999', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_user_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'id' => 1
        ]);
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $course1 = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $course2 = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $group1 = Group::Factory()->create();
        $group2 = Group::Factory()->create();
        $group3 = Group::Factory()->create();
        $userMocked = User::factory()->create([
            'customer_id' => $customer->id,
        ]);
        $userMocked->groups()->sync([
            $group1->id,
            $group2->id,
            $group3->id,
        ]);
        $userMocked->courses()->sync([
            $course1->id,
            $course2->id,
        ]);
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('create')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'name' => 'New User',
            'email' => 'acme@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'customer_id' => 1,
            'user_doc' => 'abc123',
            'phone' => '119999999999',
            'role' => RoleNames::TRAINER->value,
            'tenant_id' => $tenant->id,
            'groups' => [$group1->id, $group2->id, $group3->id],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
                'user_doc',
                'customer',
                'phone',
                'roles',
                'groups',
                'courses',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['email']);
        $this->assertIsString($json['user_doc']);
        $this->assertIsString($json['phone']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);

        $this->assertIsArray($json['customer']);
        $this->assertArrayHasKey('id', $json['customer']);
        $this->assertArrayHasKey('company_alias', $json['customer']);
        $this->assertArrayHasKey('company_name', $json['customer']);
        $this->assertArrayHasKey('company_doc', $json['customer']);
        $this->assertArrayHasKey('phone', $json['customer']);
        $this->assertArrayHasKey('site', $json['customer']);
        $this->assertArrayHasKey('address', $json['customer']);
        $this->assertArrayHasKey('country_id', $json['customer']);
        $this->assertArrayHasKey('state', $json['customer']);
        $this->assertArrayHasKey('city', $json['customer']);
        $this->assertArrayHasKey('zipcode', $json['customer']);
        $this->assertArrayHasKey('created_at', $json['customer']);

        $this->assertIsArray($json['roles']);
        foreach ($json['roles'] as $role) {
            $this->assertArrayHasKey('id', $role);
            $this->assertArrayHasKey('name', $role);
            $this->assertArrayHasKey('guard_name', $role);
            $this->assertArrayHasKey('created_at', $role);
        }

        $this->assertIsArray($json['groups']);
        foreach ($json['groups'] as $group) {
            $this->assertArrayHasKey('id', $group);
            $this->assertArrayHasKey('name', $group);
            $this->assertArrayHasKey('created_at', $group);
        }

        $this->assertIsArray($json['courses']);
        foreach ($json['courses'] as $course) {
            $this->assertArrayHasKey('id', $course);
            $this->assertArrayHasKey('name', $course);
            $this->assertArrayHasKey('price', $course);
            $this->assertArrayHasKey('vendor_id', $course);
            $this->assertArrayHasKey('is_completed', $course);
            $this->assertArrayHasKey('created_at', $course);
            $this->assertArrayHasKey('updated_at', $course);
        }
    }

    #[Test]
    public function it_validates_user_doc_with_diff_email_create()
    {
        $user = $this->authenticatedUser();
        $userMocked = User::factory()->create(['email' => 'diff@example.com']);
        User::factory()->create([
            'email' => 'acme@example.com',
            'user_doc' => 'abc123'
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('create')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'name' => 'New User',
            'email' => 'diff@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'abc123',
            'role' => RoleNames::ADMIN,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertEquals($userMocked->email, $json['email']);
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['user_doc']);
        $this->assertIsString($json['phone']);
        $this->assertNull($json['customer']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_validates_user_email_diff_user_doc_create()
    {
        $user = $this->authenticatedUser();
        $userMocked = User::factory()->create(['user_doc' => 'def345']);
        User::factory()->create([
            'email' => 'acme@example.com',
            'user_doc' => 'abc123'
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('create')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'name' => 'New User',
            'email' => 'acme@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'def345',
            'role' => RoleNames::ADMIN,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertEquals($userMocked->user_doc, $json['user_doc']);
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['email']);
        $this->assertIsString($json['phone']);
        $this->assertNull($json['customer']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_validates_professional_register_is_unique_create()
    {
        $user = $this->authenticatedUser();
        User::factory()->create(['professional_register' => 'ABC123']);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('create');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson("/api/users/create", [
            'name'                  => 'Test User',
            'email'                 => 'unique@test.com',
            'password'              => 'password123',
            'password_confirmation' => 'password123',
            'role'                  => 'Developer',
            'user_doc'              => 'XYZ999',
            'professional_register' => 'ABC123',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('professional_register'), $json['message']);
    }

    #[Test]
    public function it_validates_required_fields()
    {
        $user = $this->authenticatedUser();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('create');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'phone' => '11999999999',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_validates_customer_not_exists_create()
    {
        $user = $this->authenticatedUser();
        Customer::factory()->create(['id' => 1]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('create');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'name' => 'New User',
            'email' => 'acme@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'customer_id' => 2,
            'user_doc' => 'abc123',
            'tenant_id' => Tenant::factory()->create()->id,
            'role' => RoleNames::TRAINER->value,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('customer_id'), $json['message']);
    }

    #[Test]
    public function it_validates_user_doc_with_email_already_exists_create()
    {
        $user = $this->authenticatedUser();
        User::factory()->create([
            'email' => 'acme@example.com',
            'user_doc' => 'abc123'
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('create');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'name' => 'New User',
            'email' => 'acme@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'abc123',
            'role' => RoleNames::ADMIN,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_updates_user_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create([
            'tenant_id' => $tenant->id,
            'id' => 1
        ]);
        $entity = Entity::factory()->create();
        $training = Training::factory()->create([
            'entity_id' => $entity->id,
        ]);
        $course1 = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $course2 = Course::factory()->create([
            'training_id' => $training->id,
        ]);
        $group1 = Group::Factory()->create();
        $group2 = Group::Factory()->create();
        $group3 = Group::Factory()->create();
        // Tenant imutavel no update: o customer enviado precisa pertencer ao tenant ja guardado do usuario.
        $userMocked = User::factory()->create([
            'customer_id' => $customer->id,
            'tenant_id' => $tenant->id,
        ]);
        $userMocked->groups()->sync([
            $group1->id,
            $group2->id,
            $group3->id,
        ]);
        $userMocked->courses()->sync([
            $course1->id,
            $course2->id,
        ]);
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('update')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->patchJson("/api/users/$userMocked->id", [
            'name' => 'New User',
            'email' => 'acme@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'customer_id' => 1,
            'user_doc' => 'abc123',
            'phone' => '119999999999',
            'role' => RoleNames::TRAINER->value,
            'groups' => [$group1->id, $group2->id, $group3->id],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'name',
                'email',
                'user_doc',
                'customer',
                'phone',
                'roles',
                'groups',
                'courses',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['email']);
        $this->assertIsString($json['user_doc']);
        $this->assertIsString($json['phone']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);

        $this->assertIsArray($json['customer']);
        $this->assertArrayHasKey('id', $json['customer']);
        $this->assertArrayHasKey('company_alias', $json['customer']);
        $this->assertArrayHasKey('company_name', $json['customer']);
        $this->assertArrayHasKey('company_doc', $json['customer']);
        $this->assertArrayHasKey('phone', $json['customer']);
        $this->assertArrayHasKey('site', $json['customer']);
        $this->assertArrayHasKey('address', $json['customer']);
        $this->assertArrayHasKey('country_id', $json['customer']);
        $this->assertArrayHasKey('state', $json['customer']);
        $this->assertArrayHasKey('city', $json['customer']);
        $this->assertArrayHasKey('zipcode', $json['customer']);
        $this->assertArrayHasKey('created_at', $json['customer']);

        $this->assertIsArray($json['roles']);
        foreach ($json['roles'] as $role) {
            $this->assertArrayHasKey('id', $role);
            $this->assertArrayHasKey('name', $role);
            $this->assertArrayHasKey('guard_name', $role);
            $this->assertArrayHasKey('created_at', $role);
        }

        $this->assertIsArray($json['groups']);
        foreach ($json['groups'] as $group) {
            $this->assertArrayHasKey('id', $group);
            $this->assertArrayHasKey('name', $group);
            $this->assertArrayHasKey('created_at', $group);
        }

        $this->assertIsArray($json['courses']);
        foreach ($json['courses'] as $course) {
            $this->assertArrayHasKey('id', $course);
            $this->assertArrayHasKey('name', $course);
            $this->assertArrayHasKey('price', $course);
            $this->assertArrayHasKey('vendor_id', $course);
            $this->assertArrayHasKey('is_completed', $course);
            $this->assertArrayHasKey('created_at', $course);
            $this->assertArrayHasKey('updated_at', $course);
        }
    }

    #[Test]
    public function it_validates_user_doc_with_diff_email_update()
    {
        $user = $this->authenticatedUser();
        $userMocked = User::factory()->create(['email' => 'diff@example.com']);
        User::factory()->create([
            'email' => 'acme@example.com',
            'user_doc' => 'abc123'
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('update')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->patchJson("/api/users/$userMocked->id", [
            'name' => 'New User',
            'email' => 'diff@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'abc123',
            'role' => RoleNames::ADMIN,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertEquals($userMocked->email, $json['email']);
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['user_doc']);
        $this->assertIsString($json['phone']);
        $this->assertNull($json['customer']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_validates_user_email_diff_user_doc_update()
    {
        $user = $this->authenticatedUser();
        $userMocked = User::factory()->create(['user_doc' => 'def345']);
        User::factory()->create([
            'email' => 'acme@example.com',
            'user_doc' => 'abc123'
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('update')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->patchJson("/api/users/{$userMocked->id}", [
            'name' => 'New User',
            'email' => 'acme@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'def345',
            'role' => RoleNames::ADMIN,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertEquals($userMocked->user_doc, $json['user_doc']);
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsString($json['email']);
        $this->assertIsString($json['phone']);
        $this->assertNull($json['customer']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_validates_customer_not_exists_update()
    {
        $user = $this->authenticatedUser();
        Customer::factory()->create(['id' => 1]);
        $userMocked = User::factory()->create();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('update');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->patchJson("/api/users/{$userMocked->id}", [
            'customer_id' => 2
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('customer_id'), $json['message']);
    }

    #[Test]
    public function it_validates_professional_register_is_unique_update()
    {
        $user = $this->authenticatedUser();
        User::factory()->create(['professional_register' => 'ABC123']);
        $userMocked = User::factory()->create();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('update');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->patchJson("/api/users/{$userMocked->id}", [
            'professional_register' => 'ABC123'
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->alreadyTakenFieldMessage('professional_register'), $json['message']);
    }

    #[Test]
    public function it_validates_user_doc_with_email_already_exists_update()
    {
        $user = $this->authenticatedUser();
        $userMocked = User::factory()->create();

        User::factory()->create([
            'email' => 'acme@example.com',
            'user_doc' => 'abc123'
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('create');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->patchJson("/api/users/{$userMocked->id}", [
            'name' => 'New User',
            'email' => 'acme@example.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'abc123',
            'role' => RoleNames::ADMIN,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_deletes_user_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $userMocked = User::factory()->create();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('delete')->once();
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->deleteJson("/api/users/{$userMocked->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_hard_deletes_a_soft_deleted_user_and_returns_204()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();
        $target->delete();

        $response = $this->actingAs($admin)->deleteJson("/api/users/{$target->id}/hard-delete", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $this->assertDatabaseMissing('users', ['id' => $target->id]);
    }

    #[Test]
    public function it_returns_404_and_keeps_an_active_user_when_hard_deleting_it()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->create();

        $this->actingAs($admin)->deleteJson("/api/users/{$target->id}/hard-delete", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(404);

        $this->assertDatabaseHas('users', ['id' => $target->id, 'deleted_at' => null]);
    }

    #[Test]
    public function it_returns_404_when_hard_deleting_an_unknown_user()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->deleteJson('/api/users/999999/hard-delete', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(404);
    }

    #[Test]
    #[DataProvider('hardDeleteForbiddenRoles')]
    public function it_forbids_hard_delete_for_roles_other_than_admin_and_developer(string $role)
    {
        $actor = $this->authenticatedUser($role);
        $target = User::factory()->create();
        $target->delete();

        $this->actingAs($actor)->deleteJson("/api/users/{$target->id}/hard-delete", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(403);

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public static function hardDeleteForbiddenRoles(): array
    {
        return [
            'director' => [RoleNames::DIRECTOR->value],
            'manager' => [RoleNames::MANAGER->value],
            'trainer' => [RoleNames::TRAINER->value],
            'student' => [RoleNames::STUDENT->value],
        ];
    }

    #[Test]
    public function it_requires_authentication_to_hard_delete_a_user()
    {
        $this->deleteJson('/api/users/1/hard-delete', [], [
            'Accept' => 'application/json',
        ])->assertStatus(401);
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/courses/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/courses/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/courses/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/courses/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_requires_authentication_for_get_user_courses_endpoint()
    {
        $mockUser = User::factory()->create();

        $response = $this->getJson("/api/users/{$mockUser->id}/courses", [
            'Accept' => 'application/json'
        ]);

        $response->assertStatus(401);
    }

    #[Test]
    public function it_returns_vendor_info_in_courses_on_show_user()
    {
        $userAuth = $this->authenticatedUser();
        $vendor   = User::factory()->create(['name' => 'Vendor Name', 'email' => 'vendor@test.com']);
        $mockUser = User::factory()->create();
        $course   = Course::factory()->create(['name' => 'Test Course', 'price' => 100.00]);

        $mockUser->courses()->sync([
            $course->id => ['completed_at' => null, 'vendor_id' => $vendor->id],
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('show')
            ->once()
            ->andReturn($mockUser);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($userAuth)->getJson("/api/users/{$mockUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json['courses']);
        $this->assertCount(1, $json['courses']);

        $courseJson = $json['courses'][0];
        $this->assertEquals($course->id, $courseJson['id']);
        $this->assertFalse($courseJson['is_completed']);

        $this->assertEquals($vendor->id, $courseJson['vendor_id']);
    }

    #[Test]
    public function it_includes_soft_deleted_courses_in_courses_on_show_user()
    {
        $userAuth = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $activeCourse = Course::factory()->create();
        $deletedCourse = Course::factory()->create();

        $mockUser->courses()->sync([
            $activeCourse->id => ['completed_at' => null],
            $deletedCourse->id => ['completed_at' => null],
        ]);

        $deletedCourse->delete();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('show')
            ->once()
            ->andReturn($mockUser);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($userAuth)->getJson("/api/users/{$mockUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $courseIds = collect($response->json()['data']['courses'])->pluck('id')->all();
        $this->assertCount(2, $courseIds);
        $this->assertContains($activeCourse->id, $courseIds);
        $this->assertContains($deletedCourse->id, $courseIds);
    }

    #[Test]
    public function it_returns_null_vendor_in_courses_when_vendor_id_is_not_set()
    {
        $userAuth = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $course   = Course::factory()->create();

        $mockUser->courses()->sync([
            $course->id => ['completed_at' => Carbon::now()->format('Y-m-d H:i:s')],
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('show')
            ->once()
            ->andReturn($mockUser);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($userAuth)->getJson("/api/users/{$mockUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $courseJson = $response->json()['data']['courses'][0];
        $this->assertArrayHasKey('vendor_id', $courseJson);
        $this->assertNull($courseJson['vendor_id']);
    }

    #[Test]
    public function it_returns_wish_list_in_show_user()
    {
        $userAuth = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $course = Course::factory()->create();
        $wishListItem = UserWishList::factory()->create([
            'user_id' => $mockUser->id,
            'course_id' => $course->id,
        ]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('show')
            ->once()
            ->andReturn($mockUser);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($userAuth)->getJson("/api/users/{$mockUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json['wish_list']);
        $this->assertCount(1, $json['wish_list']);

        $wishListJson = $json['wish_list'][0];
        $this->assertEquals($wishListItem->id, $wishListJson['id']);
        $this->assertEquals($mockUser->id, $wishListJson['user_id']);
        $this->assertEquals($course->id, $wishListJson['course_id']);
        $this->assertArrayHasKey('created_at', $wishListJson);
        $this->assertArrayHasKey('updated_at', $wishListJson);
    }

    #[Test]
    public function it_returns_trails_in_show_user()
    {
        $userAuth = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $trail = Trail::factory()->create(['created_by' => $mockUser->id]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('show')
            ->once()
            ->andReturn($mockUser);

        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($userAuth)->getJson("/api/users/{$mockUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json['trails']);
        $this->assertCount(1, $json['trails']);

        $trailJson = $json['trails'][0];
        $this->assertEquals($trail->id, $trailJson['id']);
        $this->assertEquals($trail->name, $trailJson['name']);
        $this->assertEquals($mockUser->id, $trailJson['created_by']);
        $this->assertArrayHasKey('created_at', $trailJson);
        $this->assertArrayHasKey('updated_at', $trailJson);
    }

    #[Test]
    public function it_accepts_valid_base64_signature_on_create()
    {
        $user     = $this->authenticatedUser();
        $tenant   = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        $userMocked = User::factory()->create(['customer_id' => $customer->id]);
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('create')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $signature = 'data:image/png;base64,' . base64_encode(str_repeat('x', 100));

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'name'        => 'New User',
            'email'       => 'sig@test.com',
            'password'    => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc'    => 'sig123',
            'customer_id' => $customer->id,
            'role'        => RoleNames::TRAINER->value,
            'tenant_id' => $tenant->id,
            'signature'   => $signature,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_rejects_invalid_base64_signature_on_create()
    {
        $user = $this->authenticatedUser();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('create');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'name'        => 'New User',
            'email'       => 'sig@test.com',
            'password'    => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc'    => 'sig123',
            'role'        => RoleNames::ADMIN,
            'signature'   => 'not_a_valid_base64_image',
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_accepts_null_signature_on_create()
    {
        $user     = $this->authenticatedUser();
        $tenant   = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        $userMocked = User::factory()->create(['customer_id' => $customer->id]);
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('create')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->postJson('/api/users/create', [
            'name'        => 'New User',
            'email'       => 'nosig@test.com',
            'password'    => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc'    => 'nosig123',
            'customer_id' => $customer->id,
            'role'        => RoleNames::TRAINER->value,
            'tenant_id' => $tenant->id,
            'signature'   => null,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_accepts_valid_base64_signature_on_update()
    {
        $user     = $this->authenticatedUser();
        $tenant   = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'id' => 1]);

        $userMocked = User::factory()->create(['customer_id' => $customer->id]);
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('update')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $signature = 'data:image/jpeg;base64,' . base64_encode(str_repeat('y', 100));

        $response = $this->actingAs($user)->patchJson("/api/users/$userMocked->id", [
            'name'      => 'Updated User',
            'email'     => 'updsig@test.com',
            'user_doc'  => 'updsig123',
            'signature' => $signature,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_rejects_invalid_base64_signature_on_update()
    {
        $user       = $this->authenticatedUser();
        $userMocked = User::factory()->create();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('update');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->patchJson("/api/users/$userMocked->id", [
            'name'      => 'Updated User',
            'signature' => 'data:image/gif;base64,' . base64_encode('unsupported_type'),
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_accepts_null_signature_on_update()
    {
        $user     = $this->authenticatedUser();
        $tenant   = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id, 'id' => 1]);

        $userMocked = User::factory()->create(['customer_id' => $customer->id]);
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('update')
            ->once()
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->patchJson("/api/users/$userMocked->id", [
            'name'      => 'Updated User',
            'signature' => null,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_customer_id_to_manager_own_customer_on_create(): void
    {
        $customer = Customer::factory()->create();
        $manager = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => $customer->tenant_id]);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::MANAGER->value, 'guard_name' => 'api']);
        $manager->roles()->attach($role);

        $userMocked = User::factory()->create();
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($customer) {
                return $dto->customer_id === $customer->id;
            })
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($manager)->postJson('/api/users/create', [
            'name'     => 'New User',
            'email'    => 'manager_create@test.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'mgr_doc_001',
            'role'     => RoleNames::STUDENT->value,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_tenant_id_to_director_own_tenant_on_create(): void
    {
        $tenant = Tenant::factory()->create();
        $director = User::factory()->create(['tenant_id' => $tenant->id]);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::DIRECTOR->value, 'guard_name' => 'api']);
        $director->roles()->attach($role);

        $userMocked = User::factory()->create();
        $userMocked->assignRole(RoleNames::ADMIN);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($tenant) {
                return $dto->tenant_id === $tenant->id;
            })
            ->andReturn($userMocked);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($director)->postJson('/api/users/create', [
            'name'     => 'New User',
            'email'    => 'director_create@test.com',
            'password' => 'secret_password',
            'password_confirmation' => 'secret_password',
            'user_doc' => 'dir_doc_001',
            'role'     => RoleNames::STUDENT->value,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_with_array_of_tenant_ids(): void
    {
        $user = $this->authenticatedUser();
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            "/api/users/list?tenant_id[]={$tenant1->id}&tenant_id[]={$tenant2->id}&perPage=10",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_customer_id_to_manager_own_customer_on_list(): void
    {
        $customer = Customer::factory()->create();
        $manager = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => $customer->tenant_id]);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::MANAGER->value, 'guard_name' => 'api']);
        $manager->roles()->attach($role);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($customer) {
                return $dto->customer_id === $customer->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($manager)->getJson(
            '/api/users/list?perPage=10',
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_tenant_id_to_director_own_tenant_on_list(): void
    {
        $tenant = Tenant::factory()->create();
        $director = User::factory()->create(['tenant_id' => $tenant->id]);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::DIRECTOR->value, 'guard_name' => 'api']);
        $director->roles()->attach($role);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($tenant) {
                return $dto->tenant_id === $tenant->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($director)->getJson(
            '/api/users/list?perPage=10',
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_invalid_tenant_id(): void
    {
        $user = $this->authenticatedUser();

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('list');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($user)->getJson(
            '/api/users/list?tenant_id=not-an-integer&perPage=10',
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_allows_director_to_update_user_in_same_tenant(): void
    {
        $tenant = Tenant::factory()->create();
        $director = User::factory()->create(['tenant_id' => $tenant->id]);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::DIRECTOR->value, 'guard_name' => 'api']);
        $director->roles()->attach($role);

        $targetUser = User::factory()->create(['tenant_id' => $tenant->id]);
        $targetUser->roles()->attach(\Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::STUDENT->value, 'guard_name' => 'api']));

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('update')->once()->andReturn($targetUser);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($director)->patchJson("/api/users/{$targetUser->id}", [
            'name' => 'Updated Name',
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_denies_director_to_update_user_in_different_tenant(): void
    {
        $director = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::DIRECTOR->value, 'guard_name' => 'api']);
        $director->roles()->attach($role);

        $targetUser = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('update');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($director)->patchJson("/api/users/{$targetUser->id}", [
            'name' => 'Updated Name',
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_allows_manager_to_update_user_in_same_customer(): void
    {
        $customer = Customer::factory()->create();
        $manager = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => $customer->tenant_id]);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::MANAGER->value, 'guard_name' => 'api']);
        $manager->roles()->attach($role);

        $targetUser = User::factory()->create(['customer_id' => $customer->id]);
        $targetUser->roles()->attach(\Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::STUDENT->value, 'guard_name' => 'api']));

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldReceive('update')->once()->andReturn($targetUser);
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($manager)->patchJson("/api/users/{$targetUser->id}", [
            'name' => 'Updated Name',
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_denies_manager_to_update_user_in_different_customer(): void
    {
        $manager = User::factory()->create(['customer_id' => Customer::factory()->create()->id]);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::MANAGER->value, 'guard_name' => 'api']);
        $manager->roles()->attach($role);

        $targetUser = User::factory()->create(['customer_id' => Customer::factory()->create()->id]);

        $userService = Mockery::mock(UserServiceInterface::class);
        $userService->shouldNotReceive('update');
        $this->app->instance(UserServiceInterface::class, $userService);

        $response = $this->actingAs($manager)->patchJson("/api/users/{$targetUser->id}", [
            'name' => 'Updated Name',
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(403);
    }
}
