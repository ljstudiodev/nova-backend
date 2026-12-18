<?php

namespace Service;

use App\DTO\Service\User\UserServiceDTO;
use App\Enums\RoleNames;
use App\Events\SubscriptionUserCreateEvent;
use App\Events\SubscriptionUserDeleteEvent;
use App\Events\SubscriptionUserEnrollmentEvent;
use App\Events\SubscriptionUserUpdateEvent;
use App\Events\UserAchievementMetricCheckEvent;
use App\Events\UserCertificateCreateEvent;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Group;
use App\Models\User;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Implementation\User\UserService;
use App\Validators\User\UserValidator;
use Illuminate\Auth\Events\Registered;
use Illuminate\Auth\Listeners\SendEmailVerificationNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Event;
use Illuminate\Validation\ValidationException;
use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Event::fake(array_merge([UserAchievementMetricCheckEvent::class], $this->subscriptionEvents()));
    }

    /**
     * Os Listeners de subscription rodam a Action de verdade (fila sync nos testes) e esbarram nos mocks
     * de repository, entao os eventos sao fakeados e a Action fica coberta nos proprios testes.
     */
    private function subscriptionEvents(): array
    {
        return [
            SubscriptionUserCreateEvent::class,
            SubscriptionUserUpdateEvent::class,
            SubscriptionUserEnrollmentEvent::class,
            SubscriptionUserDeleteEvent::class,
        ];
    }

    #[Test]
    public function it_returns_correct_json_structure_for_users_list_and_default_paginate_qtd()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        $users = User::factory()->count(15)->create([
            'customer_id' => $customer->id,
        ]);

        foreach ($users as $user) {
            $user->courses()->attach([
                $course1->id => [
                    'completed_at' => now()->toDateTimeString(),
                ],
                $course2->id => [
                    'completed_at' => null,
                ],
            ]);
            $user->groups()->attach([$group1->id, $group2->id]);
        }

        $paginated = new LengthAwarePaginator($users->take(10), 10,10,1);

        $dto = UserServiceDTO::fromArray([]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($users[$key]->id, $data->id);
            $this->assertEquals($users[$key]->name, $data->name);
            $this->assertEquals($users[$key]->email, $data->email);
            $this->assertEquals($users[$key]->user_doc, $data->user_doc);
            $this->assertEquals($users[$key]->phone, $data->phone);
            $this->assertEquals($users[$key]->created_at, $data->created_at);
            $this->assertEquals($users[$key]->updated_at, $data->updated_at);
            $this->assertInstanceOf(Customer::class, $data->customer);
            $this->assertEquals($users[$key]->groups->first()->id, $data->groups->first()->id);
            $this->assertEquals($users[$key]->groups->last()->id, $data->groups->last()->id);
            $this->assertEquals($users[$key]->courses->first()->id , $data->courses->first()->id);
            $this->assertEquals($users[$key]->courses->first()->pivot->completed_at , $data->courses->first()->pivot->completed_at);
            $this->assertEquals($users[$key]->courses->last()->id, $data->courses->last()->id);
            $this->assertEquals($users[$key]->courses->last()->pivot->completed_at , $data->courses->last()->pivot->completed_at);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = User::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($user->take(8), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_users_by_one_customer_id_list()
    {
        $customer = Customer::factory()->create();
        $userFiltered = User::factory()->create(['customer_id' => $customer->id]);
        User::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$userFiltered]), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'customer_id' => $customer->id
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($userFiltered->customer->id, $result->items()[0]->customer->id);
    }

    #[Test]
    public function it_filters_users_by_multiple_customer_id_list()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        $user1 = User::factory()->create(['customer_id' => $customer1->id]);
        $user2 = User::factory()->create(['customer_id' => $customer2->id]);
        User::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$user1, $user2]), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'customer_id' => [$customer1->id, $customer2->id]
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($user1->customer->id, $result->items()[0]->customer->id);
        $this->assertEquals($user2->customer->id, $result->items()[1]->customer->id);
    }

    #[Test]
    public function it_fails_filters_users_by_customer_id_list()
    {
        $customer = Customer::factory()->create();
        User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('getUsers');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'customer_id' => [$customer->name]
        ]);

        $service = new UserService($userRepository, new UserValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The customer id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_users_by_one_group_list()
    {
        $group = Group::factory()->create();
        $userFiltered = User::factory()->create();
        $userFiltered->groups()->attach([$group->id]);
        User::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$userFiltered]), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'groups' => $group->id
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($userFiltered->groups->first()->id, $result->items()[0]->groups->first()->id);
    }

    #[Test]
    public function it_filters_users_by_multiple_groups_list()
    {
        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user1->groups()->attach([$group1->id]);
        $user2->groups()->attach([$group2->id]);
        User::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$user1, $user2]), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'groups' => [$group1->id, $group2->id]
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($user1->groups->first()->id, $result->items()[0]->groups->first()->id);
        $this->assertEquals($user2->groups->first()->id, $result->items()[1]->groups->first()->id);
    }

    #[Test]
    public function it_fails_filters_users_by_group_list()
    {
        $group = Group::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('getUsers');

        $dto = UserServiceDTO::fromArray([
            'groups' => [$group->name]
        ]);

        $service = new UserService($userRepository, new UserValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The groups must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_users_by_one_course_list()
    {
        $course = Course::factory()->create();
        $userFiltered = User::factory()->create();
        $userFiltered->courses()->attach([$course->id]);
        User::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$userFiltered]), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'courses' => $course->id
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($userFiltered->courses->first()->id, $result->items()[0]->courses->first()->id);
    }

    #[Test]
    public function it_filters_users_by_multiple_course_list()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user1->courses()->attach([$course1->id]);
        $user2->courses()->attach([$course2->id]);
        User::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$user1, $user2]), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'courses' => [$course1->id, $course2->id]
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($user1->courses->first()->id, $result->items()[0]->courses->first()->id);
        $this->assertEquals($user2->courses->first()->id, $result->items()[1]->courses->first()->id);
    }

    #[Test]
    public function it_fails_filters_users_by_course_list()
    {
        $course = Course::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('getUsers');

        $dto = UserServiceDTO::fromArray([
            'courses' => [$course->name]
        ]);

        $service = new UserService($userRepository, new UserValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The courses must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_users_list_by_one_role_name()
    {
        $userFiltered = User::factory()->create();
        $userFiltered->assignRole(RoleNames::STUDENT->value);
        User::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$userFiltered]), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'role' => RoleNames::STUDENT->value
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($userFiltered->name, $result->items()[0]->name);
    }

    #[Test]
    public function it_filters_users_list_by_role_multiple_name()
    {
        $user1 = User::factory()->create();
        $user1->assignRole(RoleNames::STUDENT->value);
        $user2 = User::factory()->create();
        $user2->assignRole(RoleNames::TRAINER->value);
        User::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$user1, $user2]), 10,8,1);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUsers')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'role' => [RoleNames::STUDENT, RoleNames::TRAINER]
        ]);

        $service = new UserService($userRepository, new UserValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($user1->name, $result->items()[0]->name);
        $this->assertEquals($user2->name, $result->items()[1]->name);
    }

    #[Test]
    public function it_fails_filters_users_list_by_role_name()
    {
        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('getUsers');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'role' => [RoleNames::STUDENT->value]
        ]);

        $service = new UserService($userRepository, new UserValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The role must be a role name or an array of role name.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_user_find_by_id()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        $user = User::factory()->create([
            'customer_id' => $customer->id,
        ]);
        $user->courses()->attach([
            $course1->id => [
                'completed_at' => now()->toDateTimeString(),
            ],
            $course2->id => [
                'completed_at' => null,
            ],
        ]);
        $user->groups()->attach([$group1->id, $group2->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')
            ->once()
            ->andReturn($user);

        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());
        $data = $service->show($user->id);

        $this->assertEquals($user->id, $data->id);
        $this->assertEquals($user->name, $data->name);
        $this->assertEquals($user->email, $data->email);
        $this->assertEquals($user->user_doc, $data->user_doc);
        $this->assertEquals($user->phone, $data->phone);
        $this->assertEquals($user->created_at, $data->created_at);
        $this->assertEquals($user->updated_at, $data->updated_at);
        $this->assertInstanceOf(Customer::class, $data->customer);
        $this->assertEquals($user->groups->first()->id, $data->groups->first()->id);
        $this->assertEquals($user->groups->last()->id, $data->groups->last()->id);
        $this->assertEquals($user->courses->first()->id , $data->courses->first()->id);
        $this->assertEquals($user->courses->first()->pivot->completed_at , $data->courses->first()->pivot->completed_at);
        $this->assertEquals($user->courses->last()->id, $data->courses->last()->id);
        $this->assertEquals($user->courses->last()->pivot->completed_at , $data->courses->last()->pivot->completed_at);
    }

    #[Test]
    public function it_returns_for_non_existent_user_find_by_id()
    {
        $randomId = random_int(3,10);
        User::factory()->create(['id' => 2]);
        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_user_and_returns_correct_structure()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        $user = User::factory()->create([
            'customer_id' => $customer->id,
        ]);
        $user->courses()->attach([
            $course1->id => [
                'completed_at' => null,
            ],
            $course2->id => [
                'completed_at' => null,
            ],
        ]);
        $user->groups()->attach([$group1->id, $group2->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')
            ->once()
            ->andReturn($user);
        $userRepository->shouldReceive('syncUserGroups')
            ->once()
            ->andReturnNull();
        $userRepository->shouldReceive('createUserRoles')
            ->once()
            ->andReturnNull();
        $userRepository->shouldReceive('syncUserCourses')
            ->once()
            ->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1->id, $group2->id],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => null,
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);
        $data = $service->create($dto);

        $this->assertEquals($user->id, $data->id);
        $this->assertEquals($user->name, $data->name);
        $this->assertEquals($user->email, $data->email);
        $this->assertEquals($user->user_doc, $data->user_doc);
        $this->assertEquals($user->phone, $data->phone);
        $this->assertEquals($user->created_at, $data->created_at);
        $this->assertEquals($user->updated_at, $data->updated_at);
        $this->assertInstanceOf(Customer::class, $data->customer);
        $this->assertEquals($user->groups->first()->id, $data->groups->first()->id);
        $this->assertEquals($user->groups->last()->id, $data->groups->last()->id);
        $this->assertEquals($user->courses->first()->id , $data->courses->first()->id);
        $this->assertEquals($user->courses->first()->pivot->completed_at , $data->courses->first()->pivot->completed_at);
        $this->assertEquals($user->courses->last()->id, $data->courses->last()->id);
        $this->assertEquals($user->courses->last()->pivot->completed_at , $data->courses->last()->pivot->completed_at);
    }

    #[Test]
    public function it_validates_if_customer_exists_on_create()
    {
        $randomId = random_int(2,10);

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        Customer::factory()->create(['id' => 1]);

        $user = User::factory()->create();
        $user->courses()->attach([
            $course1->id => [
                'completed_at' => now()->toDateTimeString(),
            ],
            $course2->id => [
                'completed_at' => null,
            ],
        ]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('create');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $randomId,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1->id, $group2->id],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_if_groups_exists_on_create()
    {
        $randomId1 = random_int(3,10);
        $randomId2 = random_int(11,20);

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        Group::factory()->create(['id' => 1]);
        Group::factory()->create(['id' => 2]);

        $customer = Customer::factory()->create(['id' => 1]);

        User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('create');

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$randomId1, $randomId2],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_if_courses_exists_on_create()
    {
        $randomId1 = random_int(3,10);
        $randomId2 = random_int(11,20);

        Course::factory()->create(['id' => 1]);
        Course::factory()->create(['id' => 2]);

        $group1 = Group::factory()->create(['id' => 1]);
        $group2 = Group::factory()->create(['id' => 2]);

        $customer = Customer::factory()->create(['id' => 1]);

        User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('create');

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1, $group2],
            'courses' => [
                [
                    'course_id' => $randomId1,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $randomId2,
                    'completed_at' => null,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_user_doc_and_email_already_exists_create()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        User::factory()->create([
            'user_doc' => 'ABC123',
            'email' => 'acme@example.com'
        ]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('create');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1->id, $group2->id],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_professional_register_is_unique_create()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        User::factory()->create(['professional_register' => 'ABC123']);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('create');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'professional_register' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1->id, $group2->id],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);

        $service = new UserService($userRepository, new UserValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->alreadyTakenFieldMessage('professional_register'));
        $service->create($dto);
    }

    #[Test]
    public function it_updates_user_and_returns_correct_structure()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        $user = User::factory()->create([
            'customer_id' => $customer->id,
        ]);
        $user->courses()->attach([
            $course1->id => [
                'completed_at' => now()->toDateTimeString(),
            ],
            $course2->id => [
                'completed_at' => null,
            ],
        ]);
        $user->groups()->attach([$group1->id, $group2->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('update')
            ->once()
            ->andReturn($user);
        $userRepository->shouldReceive('getUserById')
            ->once()
            ->andReturn($user);
        $userRepository->shouldReceive('syncUserGroups')
            ->once()
            ->andReturnNull();
        $userRepository->shouldReceive('syncUserRoles')
            ->once()
            ->andReturnNull();
        $userRepository->shouldReceive('syncUserCourses')
            ->once()
            ->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1->id, $group2->id],
            'courses' => [
                [
                    'course_id' => $course1->id,
                ],
                [
                    'course_id' => $course2->id,
                ]
            ],
        ]);
        $data = $service->update($dto, $user->id);

        $this->assertEquals($user->id, $data->id);
        $this->assertEquals($user->name, $data->name);
        $this->assertEquals($user->email, $data->email);
        $this->assertEquals($user->user_doc, $data->user_doc);
        $this->assertEquals($user->phone, $data->phone);
        $this->assertEquals($user->created_at, $data->created_at);
        $this->assertEquals($user->updated_at, $data->updated_at);
        $this->assertInstanceOf(Customer::class, $data->customer);
        $this->assertEquals($user->groups->first()->id, $data->groups->first()->id);
        $this->assertEquals($user->groups->last()->id, $data->groups->last()->id);
        $this->assertEquals($user->courses->first()->id , $data->courses->first()->id);
        $this->assertEquals($user->courses->first()->pivot->completed_at , $data->courses->first()->pivot->completed_at);
        $this->assertEquals($user->courses->last()->id, $data->courses->last()->id);
        $this->assertEquals($user->courses->last()->pivot->completed_at , $data->courses->last()->pivot->completed_at);
    }

    #[Test]
    public function it_syncs_groups_when_groups_sent_as_empty_array_on_update()
    {
        $group = Group::factory()->create();
        $user = User::factory()->create();
        $user->groups()->attach([$group->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('update')->once()->andReturn($user);
        $userRepository->shouldReceive('getUserById')->once()->andReturn($user);
        $userRepository->shouldReceive('syncUserGroups')
            ->once()
            ->withArgs(fn ($updatedUser, $dto) => $dto->groups === [])
            ->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'groups' => [],
        ]);
        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_syncs_courses_when_courses_sent_as_empty_array_on_update()
    {
        $course = Course::factory()->create();
        $user = User::factory()->create();
        $user->courses()->attach([$course->id => ['completed_at' => null]]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('update')->once()->andReturn($user);
        $userRepository->shouldReceive('getUserById')->once()->andReturn($user);
        $userRepository->shouldReceive('syncUserCourses')
            ->once()
            ->withArgs(fn ($updatedUser, $dto) => $dto->courses === [])
            ->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'courses' => [],
        ]);
        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_validates_if_customer_exists_on_update()
    {
        $randomId = random_int(2,10);

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        Customer::factory()->create(['id' => 1]);

        $user = User::factory()->create([
            'customer_id' => 1,
        ]);
        $user->courses()->attach([
            $course1->id => [
                'completed_at' => null,
            ],
            $course2->id => [
                'completed_at' => null,
            ],
        ]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('update');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $randomId,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1->id, $group2->id],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_validates_if_groups_exists_on_update()
    {
        $randomId1 = random_int(3,10);
        $randomId2 = random_int(11,20);

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        Group::factory()->create(['id' => 1]);
        Group::factory()->create(['id' => 2]);

        $customer = Customer::factory()->create(['id' => 1]);

        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('update');

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$randomId1, $randomId2],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_validates_if_courses_exists_on_update()
    {
        $randomId1 = random_int(3,10);
        $randomId2 = random_int(11,20);

        Course::factory()->create(['id' => 1]);
        Course::factory()->create(['id' => 2]);

        $group1 = Group::factory()->create(['id' => 1]);
        $group2 = Group::factory()->create(['id' => 2]);

        $customer = Customer::factory()->create(['id' => 1]);

        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('update');

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1, $group2],
            'courses' => [
                [
                    'course_id' => $randomId1,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $randomId2,
                    'completed_at' => null,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_validates_user_doc_and_email_already_exists_update()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        User::factory()->create([
            'user_doc' => 'ABC123',
            'email' => 'acme@example.com'
        ]);

        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('update');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1->id, $group2->id],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_validates_professional_register_is_unique_update()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        User::factory()->create(['professional_register' => 'ABC123']);
        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('update');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $dto = UserServiceDTO::fromArray([
            'name' => 'Alpha User',
            'email' => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'professional_register' => 'ABC123',
            'customer_id' => $customer->id,
            'phone' => '11999999999',
            'role' => RoleNames::STUDENT->value,
            'groups' => [$group1->id, $group2->id],
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'completed_at' => now()->toDateTimeString(),
                ],
                [
                    'course_id' => $course2->id,
                    'completed_at' => null,
                ]
            ],
        ]);

        $service = new UserService($userRepository, new UserValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->alreadyTakenFieldMessage('professional_register'));
        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_deletes_user()
    {
        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('delete')
            ->once();
        $userRepository->shouldReceive('getUserById')
            ->once()
            ->andReturn($user);

        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());


        $service->delete($user->id);
    }

    #[Test]
    public function it_hard_deletes_a_soft_deleted_user_through_the_trashed_lookup()
    {
        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getOnlyTrashedUsers')
            ->once()
            ->with($user->id)
            ->andReturn($user);
        $userRepository->shouldReceive('hardDelete')->once()->with($user);
        $userRepository->shouldNotReceive('getUserById');
        $userRepository->shouldNotReceive('delete');

        $service = new UserService($userRepository, new UserValidator());
        $service->hardDelete($user->id);
    }

    #[Test]
    public function it_removes_a_soft_deleted_user_from_the_database_on_hard_delete()
    {
        $user = User::factory()->create();
        $user->delete();

        $service = new UserService(app(UserRepositoryInterface::class), new UserValidator());
        $service->hardDelete($user->id);

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }

    #[Test]
    public function it_does_not_hard_delete_an_active_user()
    {
        $user = User::factory()->create();

        $service = new UserService(app(UserRepositoryInterface::class), new UserValidator());

        try {
            $service->hardDelete($user->id);
            $this->fail('Expected ModelNotFoundException was not thrown.');
        } catch (ModelNotFoundException $e) {
            $this->assertDatabaseHas('users', ['id' => $user->id, 'deleted_at' => null]);
        }
    }

    #[Test]
    public function it_throws_model_not_found_when_hard_deleting_an_unknown_user()
    {
        $service = new UserService(app(UserRepositoryInterface::class), new UserValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->hardDelete(999999);
    }

    #[Test]
    public function it_validates_voucher_is_unique_on_update()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        // Another user already owns this voucher
        User::factory()->create(['voucher' => 'TAKEN-VOUCHER']);

        // User being updated (different user, no voucher yet)
        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('update');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name'     => 'Alpha User',
            'email'    => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone'    => '11999999999',
            'role'     => RoleNames::STUDENT->value,
            'groups'   => [$group1->id, $group2->id],
            'voucher'  => 'TAKEN-VOUCHER',
            'courses'  => [
                ['course_id' => $course1->id, 'completed_at' => now()->toDateTimeString()],
                ['course_id' => $course2->id,  'completed_at' => null],
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_allows_update_with_own_voucher()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();
        $group2 = Group::factory()->create();

        $customer = Customer::factory()->create();

        // User already owns this voucher — should be allowed to keep it on update
        $user = User::factory()->create([
            'customer_id' => $customer->id,
            'voucher'     => 'MY-OWN-VOUCHER',
        ]);
        $user->courses()->attach([
            $course1->id => ['completed_at' => now()->toDateTimeString()],
            $course2->id => ['completed_at' => null],
        ]);
        $user->groups()->attach([$group1->id, $group2->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')->once()->andReturn($user);
        $userRepository->shouldReceive('update')->once()->andReturn($user);
        $userRepository->shouldReceive('syncUserRoles')->once()->andReturnNull();
        $userRepository->shouldReceive('getUserByVoucher')
            ->once()
            ->with('MY-OWN-VOUCHER')
            ->andReturn($user);
        $userRepository->shouldReceive('syncUserCourses')->once()->andReturnNull();
        $userRepository->shouldReceive('syncUserGroups')->once()->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name'     => 'Alpha User',
            'email'    => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone'    => '11999999999',
            'role'     => RoleNames::STUDENT->value,
            'groups'   => [$group1->id, $group2->id],
            'voucher'  => 'MY-OWN-VOUCHER',
            'courses'  => [
                ['course_id' => $course1->id],
                ['course_id' => $course2->id],
            ],
        ]);

        $data = $service->update($dto, $user->id);

        $this->assertEquals($user->id, $data->id);
        $this->assertEquals('MY-OWN-VOUCHER', $data->voucher);
    }

    #[Test]
    public function it_creates_user_with_voucher_applies_vendor_id_to_all_courses()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();

        $customer = Customer::factory()->create();

        $vendor = User::factory()->create(['voucher' => 'VENDOR-CODE-123']);

        $user = User::factory()->create(['customer_id' => $customer->id]);
        $user->courses()->attach([
            $course1->id => ['completed_at' => now()->toDateTimeString(), 'vendor_id' => $vendor->id],
            $course2->id => ['completed_at' => null, 'vendor_id' => $vendor->id],
        ]);
        $user->groups()->attach([$group1->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')->once()->andReturn($user);
        $userRepository->shouldReceive('createUserRoles')->once()->andReturnNull();
        $userRepository->shouldReceive('getUserByVoucher')
            ->once()
            ->with('VENDOR-CODE-123')
            ->andReturn($vendor);
        $userRepository->shouldReceive('syncUserCourses')
            ->once()
            ->withArgs(function ($receivedUser, $dto) use ($vendor) {
                $syncData = $dto->toArray();
                foreach ($syncData as $pivotData) {
                    if ($pivotData['vendor_id'] !== $vendor->id) {
                        return false;
                    }
                }
                return count($syncData) === 2;
            });
        $userRepository->shouldReceive('syncUserGroups')->once()->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        /** @var MockInterface $userValidator */
        $userValidator = Mockery::mock(UserValidator::class);
        $userValidator->shouldReceive('validate')->andReturnNull();

        $service = new UserService($userRepository, $userValidator);

        $dto = UserServiceDTO::fromArray([
            'name'     => 'Alpha User',
            'email'    => 'acme@example.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone'    => '11999999999',
            'role'     => RoleNames::STUDENT->value,
            'groups'   => [$group1->id],
            'voucher'  => 'VENDOR-CODE-123',
            'courses'  => [
                ['course_id' => $course1->id, 'completed_at' => now()->toDateTimeString()],
                ['course_id' => $course2->id,  'completed_at' => null],
            ],
        ]);

        $data = $service->create($dto);

        $this->assertEquals($user->id, $data->id);
    }

    #[Test]
    public function it_creates_user_without_voucher_does_not_call_get_user_by_voucher()
    {
        $course1 = Course::factory()->create();

        $group1 = Group::factory()->create();

        $customer = Customer::factory()->create();

        $user = User::factory()->create(['customer_id' => $customer->id]);
        $user->courses()->attach([
            $course1->id => ['completed_at' => null],
        ]);
        $user->groups()->attach([$group1->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')->once()->andReturn($user);
        $userRepository->shouldReceive('createUserRoles')->once()->andReturnNull();
        $userRepository->shouldNotReceive('getUserByVoucher');
        $userRepository->shouldReceive('syncUserCourses')
            ->once()
            ->withArgs(function ($receivedUser, $dto) {
                $syncData = $dto->toArray();
                foreach ($syncData as $pivotData) {
                    if (!is_null($pivotData['vendor_id'])) {
                        return false;
                    }
                }
                return count($syncData) === 1;
            });
        $userRepository->shouldReceive('syncUserGroups')->once()->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        /** @var MockInterface $userValidator */
        $userValidator = Mockery::mock(UserValidator::class);
        $userValidator->shouldReceive('validate')->andReturnNull();

        $service = new UserService($userRepository, $userValidator);

        $dto = UserServiceDTO::fromArray([
            'name'     => 'Beta User',
            'email'    => 'beta@consulting.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'DEF456',
            'customer_id' => $customer->id,
            'phone'    => '11888888888',
            'role'     => RoleNames::STUDENT->value,
            'groups'   => [$group1->id],
            'courses'  => [
                ['course_id' => $course1->id, 'completed_at' => null],
            ],
        ]);

        $data = $service->create($dto);

        $this->assertEquals($user->id, $data->id);
    }

    #[Test]
    public function it_updates_user_with_voucher_applies_vendor_id_to_all_courses()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $group1 = Group::factory()->create();

        $customer = Customer::factory()->create();

        $vendor = User::factory()->create(['voucher' => 'VENDOR-UPDATE-456']);

        $user = User::factory()->create(['customer_id' => $customer->id]);
        $user->courses()->attach([
            $course1->id => ['completed_at' => now()->toDateTimeString(), 'vendor_id' => $vendor->id],
            $course2->id => ['completed_at' => null, 'vendor_id' => $vendor->id],
        ]);
        $user->groups()->attach([$group1->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')->once()->andReturn($user);
        $userRepository->shouldReceive('update')->once()->andReturn($user);
        $userRepository->shouldReceive('syncUserRoles')->once()->andReturnNull();
        $userRepository->shouldReceive('getUserByVoucher')
            ->once()
            ->with('VENDOR-UPDATE-456')
            ->andReturn($vendor);
        $userRepository->shouldReceive('syncUserCourses')
            ->once()
            ->withArgs(function ($receivedUser, $dto) use ($vendor) {
                $syncData = $dto->toArray();
                foreach ($syncData as $pivotData) {
                    if ($pivotData['vendor_id'] !== $vendor->id) {
                        return false;
                    }
                }
                return count($syncData) === 2;
            });
        $userRepository->shouldReceive('syncUserGroups')->once()->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        /** @var MockInterface $userValidator */
        $userValidator = Mockery::mock(UserValidator::class);
        $userValidator->shouldReceive('validate')->andReturnNull();

        $service = new UserService($userRepository, $userValidator);

        $dto = UserServiceDTO::fromArray([
            'name'     => 'Alpha User Updated',
            'email'    => 'updated@consulting.com',
            'password' => 'super_secret_password',
            'password_confirmation' => 'super_secret_password',
            'user_doc' => 'ABC123',
            'customer_id' => $customer->id,
            'phone'    => '11999999999',
            'role'     => RoleNames::STUDENT->value,
            'groups'   => [$group1->id],
            'voucher'  => 'VENDOR-UPDATE-456',
            'courses'  => [
                ['course_id' => $course1->id, 'completed_at' => now()->toDateTimeString()],
                ['course_id' => $course2->id,  'completed_at' => null],
            ],
        ]);

        $data = $service->update($dto, $user->id);

        $this->assertEquals($user->id, $data->id);
    }

    #[Test]
    public function it_creates_user_with_signature()
    {
        $customer  = Customer::factory()->create();
        $user      = User::factory()->create(['customer_id' => $customer->id]);
        $signature = 'data:image/png;base64,' . base64_encode(str_repeat('x', 100));

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')->once()->andReturn($user);
        $userRepository->shouldReceive('createUserRoles')->once()->andReturnNull();
        $userRepository->shouldReceive('syncUserSignature')->once()->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name'        => 'Test User',
            'email'       => 'sig@test.com',
            'password'    => 'password123',
            'password_confirmation' => 'password123',
            'user_doc'    => 'DOC123',
            'customer_id' => $customer->id,
            'role'        => RoleNames::STUDENT->value,
            'signature'   => $signature,
        ]);

        $result = $service->create($dto);

        $this->assertEquals($user->id, $result->id);
    }

    #[Test]
    public function it_creates_user_without_signature_does_not_call_sync_signature()
    {
        $customer = Customer::factory()->create();
        $user     = User::factory()->create(['customer_id' => $customer->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')->once()->andReturn($user);
        $userRepository->shouldReceive('createUserRoles')->once()->andReturnNull();
        $userRepository->shouldNotReceive('syncUserSignature');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name'        => 'Test User',
            'email'       => 'nosig@test.com',
            'password'    => 'password123',
            'password_confirmation' => 'password123',
            'user_doc'    => 'DOC456',
            'customer_id' => $customer->id,
            'role'        => RoleNames::STUDENT->value,
        ]);

        $service->create($dto);
    }

    #[Test]
    public function it_dispatches_registered_event_when_user_is_created()
    {
        Event::fake(array_merge([Registered::class], $this->subscriptionEvents()));

        $customer = Customer::factory()->create();
        $user     = User::factory()->create(['customer_id' => $customer->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')->once()->andReturn($user);
        $userRepository->shouldReceive('createUserRoles')->once()->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name'        => 'Test User',
            'email'       => 'registered@test.com',
            'password'    => 'password123',
            'password_confirmation' => 'password123',
            'user_doc'    => 'DOC789',
            'customer_id' => $customer->id,
            'role'        => RoleNames::STUDENT->value,
        ]);

        $service->create($dto);

        Event::assertDispatchedTimes(Registered::class, 1);
        Event::assertDispatched(Registered::class, fn (Registered $event) => $event->user->is($user));
    }

    #[Test]
    public function it_does_not_dispatch_registered_event_when_creation_fails()
    {
        Event::fake(array_merge([Registered::class], $this->subscriptionEvents()));

        $customer = Customer::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('create')->once()->andThrow(new \RuntimeException('fail'));
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'name'        => 'Test User',
            'email'       => 'fail@test.com',
            'password'    => 'password123',
            'password_confirmation' => 'password123',
            'user_doc'    => 'DOC000',
            'customer_id' => $customer->id,
            'role'        => RoleNames::STUDENT->value,
        ]);

        try {
            $service->create($dto);
            $this->fail('Expected exception was not thrown.');
        } catch (\RuntimeException) {
            // esperado
        }

        Event::assertNotDispatched(Registered::class);
    }

    #[Test]
    public function it_sends_verification_notification_when_registered_event_is_handled()
    {
        Notification::fake();

        $user = User::factory()->create(['email_verified_at' => null]);

        (new SendEmailVerificationNotification())->handle(new Registered($user));

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    #[Test]
    public function it_updates_user_with_signature()
    {
        $customer  = Customer::factory()->create();
        $user      = User::factory()->create(['customer_id' => $customer->id]);
        $signature = 'data:image/jpeg;base64,' . base64_encode(str_repeat('y', 100));

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')->once()->andReturn($user);
        $userRepository->shouldReceive('update')->once()->andReturn($user);
        $userRepository->shouldReceive('syncUserSignature')->once()->andReturnNull();
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $userValidator = Mockery::mock(UserValidator::class);
        $userValidator->shouldReceive('validate')->andReturnNull();

        $service = new UserService($userRepository, $userValidator);

        $dto = UserServiceDTO::fromArray([
            'name'      => 'Updated User',
            'signature' => $signature,
        ]);

        $result = $service->update($dto, $user->id);

        $this->assertEquals($user->id, $result->id);
    }

    #[Test]
    public function it_updates_user_without_signature_does_not_call_sync_signature()
    {
        $customer = Customer::factory()->create();
        $user     = User::factory()->create(['customer_id' => $customer->id]);

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')->once()->andReturn($user);
        $userRepository->shouldReceive('update')->once()->andReturn($user);
        $userRepository->shouldNotReceive('syncUserSignature');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $userValidator = Mockery::mock(UserValidator::class);
        $userValidator->shouldReceive('validate')->andReturnNull();

        $service = new UserService($userRepository, $userValidator);

        $dto = UserServiceDTO::fromArray(['name' => 'Updated User']);

        $service->update($dto, $user->id);
    }

    #[Test]
    public function it_marks_user_course_completed_and_calls_repository_with_correct_course_id()
    {
        // O listener de certificado roda sync nos testes e usa o repositório real; aqui só o service interessa.
        Event::fake([UserAchievementMetricCheckEvent::class, UserCertificateCreateEvent::class]);

        $user = User::factory()->create();
        $course = Course::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')
            ->once()
            ->andReturn($user);
        $userRepository->shouldReceive('markCourseCompleted')
            ->once()
            ->withArgs(function ($receivedUser, $dtoRepository) use ($user, $course) {
                return $receivedUser->id === $user->id
                    && $dtoRepository->courseIds === [$course->id];
            })
            ->andReturn($user);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'courses' => [
                ['course_id' => $course->id],
            ],
        ]);

        $service->setCompletedUserCourses($dto, $user->id);
    }

    #[Test]
    public function it_marks_multiple_user_courses_completed_in_a_single_call()
    {
        Event::fake([UserAchievementMetricCheckEvent::class, UserCertificateCreateEvent::class]);

        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')
            ->once()
            ->andReturn($user);
        $userRepository->shouldReceive('markCourseCompleted')
            ->once()
            ->withArgs(fn ($receivedUser, $dtoRepository) => $dtoRepository->courseIds === [$course1->id, $course2->id])
            ->andReturn($user);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'courses' => [
                ['course_id' => $course1->id],
                ['course_id' => $course2->id],
            ],
        ]);

        $service->setCompletedUserCourses($dto, $user->id);
    }

    #[Test]
    public function it_dispatches_the_certificate_event_with_the_user_id_and_the_completed_course_ids()
    {
        Event::fake([UserAchievementMetricCheckEvent::class, UserCertificateCreateEvent::class]);
        $user = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $service = new UserService(app()->make(UserRepositoryInterface::class), new UserValidator());
        $service->setCompletedUserCourses(UserServiceDTO::fromArray([
            'courses' => [
                ['course_id' => $course1->id],
                ['course_id' => $course2->id],
            ],
        ]), $user->id);

        Event::assertDispatched(
            UserCertificateCreateEvent::class,
            fn (UserCertificateCreateEvent $event) => $event->user_id === $user->id
                && $event->course_ids === [$course1->id, $course2->id]
        );
        Event::assertDispatchedTimes(UserCertificateCreateEvent::class, 1);
    }

    #[Test]
    public function it_does_not_dispatch_the_certificate_event_when_the_completion_payload_is_invalid()
    {
        Event::fake([UserAchievementMetricCheckEvent::class, UserCertificateCreateEvent::class]);
        $user = User::factory()->create();

        $service = new UserService(app()->make(UserRepositoryInterface::class), new UserValidator());

        try {
            $service->setCompletedUserCourses(UserServiceDTO::fromArray([
                'courses' => [['course_id' => 999999]],
            ]), $user->id);
            $this->fail('Esperado ValidationException');
        } catch (ValidationException) {
        }

        Event::assertNotDispatched(UserCertificateCreateEvent::class);
    }

    #[Test]
    public function it_issues_the_certificate_for_an_enrolled_course_when_the_event_is_handled()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create(['certificate_validity_months' => 12]);
        $user->courses()->attach($course->id, ['completed_at' => null]);

        $service = new UserService(app()->make(UserRepositoryInterface::class), new UserValidator());
        $service->setCompletedUserCourses(UserServiceDTO::fromArray([
            'courses' => [['course_id' => $course->id]],
        ]), $user->id);

        $this->assertDatabaseHas('certificates', ['user_id' => $user->id, 'course_id' => $course->id]);
        $this->assertNotNull(\App\Models\Certificate::first()->due_date);
    }

    #[Test]
    public function it_validates_course_id_must_exist_on_set_completed_user_courses()
    {
        $user = User::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('markCourseCompleted');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'courses' => [
                ['course_id' => 999999],
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->setCompletedUserCourses($dto, $user->id);
    }

    #[Test]
    public function it_accepts_completed_at_in_payload_on_set_completed_user_courses()
    {
        Event::fake([UserAchievementMetricCheckEvent::class, UserCertificateCreateEvent::class]);

        $user = User::factory()->create();
        $course = Course::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldReceive('getUserById')
            ->once()
            ->andReturn($user);
        $userRepository->shouldReceive('markCourseCompleted')
            ->once()
            ->withArgs(fn ($receivedUser, $dtoRepository) => $dtoRepository->courseIds === [$course->id])
            ->andReturn($user);
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'courses' => [
                ['course_id' => $course->id, 'completed_at' => now()->toDateTimeString()],
            ],
        ]);

        $service->setCompletedUserCourses($dto, $user->id);
    }

    #[Test]
    public function it_validates_completed_at_must_be_a_valid_date_on_set_completed_user_courses()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        $userRepository = Mockery::mock(UserRepositoryInterface::class);
        $userRepository->shouldNotReceive('markCourseCompleted');
        $this->app->instance(UserRepositoryInterface::class, $userRepository);

        $service = new UserService($userRepository, new UserValidator());

        $dto = UserServiceDTO::fromArray([
            'courses' => [
                ['course_id' => $course->id, 'completed_at' => 'not-a-date'],
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->setCompletedUserCourses($dto, $user->id);
    }
}
