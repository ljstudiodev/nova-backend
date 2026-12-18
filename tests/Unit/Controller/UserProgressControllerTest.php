<?php

namespace Controller;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Enums\ActivityTypes;
use App\Events\ActivityStoreEvent;
use Illuminate\Support\Facades\Event;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserProgress;
use App\Services\Contracts\User\UserProgressServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserProgressControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_user_progress_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $userProgress = UserProgress::factory()->count(15)->create()->withRelationshipAutoloading();
        $paginated = new LengthAwarePaginator($userProgress->take(10), 10,10,1);

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson('/api/users-progress/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'user',
                    'lesson',
                    'progress_time',
                    'is_completed',
                    'completed_at'
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $userProgress) {
            $this->assertIsInt($userProgress['id']);
            $this->assertIsArray($userProgress['user']);
            $this->assertIsArray($userProgress['lesson']);
            $this->assertIsBool((bool)$userProgress['is_completed']);
            $this->assertTrue(is_string($userProgress['completed_at']) || is_null($userProgress['completed_at']));
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        UserProgress::factory()->count(10)->create();
        $userProgress = UserProgress::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($userProgress->take(8), 10,8,1);

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson('/api/users-progress/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_users_progress_by_one_user_id_list()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $userProgressFiltered = UserProgress::factory()->create(['user_id' => $mockUser->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$userProgressFiltered], 10,8,1);

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson("/api/users-progress/list?user_id=$mockUser->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($userProgressFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_filters_users_progress_by_multiple_user_id_list()
    {
        $user = $this->authenticatedUser();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $userProgress1 = UserProgress::factory()->create(['user_id' => $user1->id]);
        $userProgress2 = UserProgress::factory()->create(['user_id' => $user2->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$userProgress1, $userProgress2], 10,8,1);

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson("/api/users-progress/list?user_id[]=$user1->id&user_id[]=$user2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($userProgress1->user->id, $json[0]['user']['id']);
        $this->assertEquals($userProgress2->user->id, $json[1]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_users_progress_by_user_id_list()
    {
        // Admin não recebe injeção de user_id — consegue disparar o erro de validação
        $user = $this->authenticatedUser(RoleNames::ADMIN->value);
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldNotReceive('list');

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson("/api/users-progress/list?user_id[]=$user1->name&user_id[]=$user2->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The user id must be an integer or an array of integers.']);
    }

    #[Test]
    public function it_developer_list_is_not_filtered_by_user_id()
    {
        // Developer não recebe injeção de user_id — parâmetros inválidos devem falhar na validação
        $user = $this->authenticatedUser(RoleNames::DEVELOPER->value);

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldNotReceive('list');

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson('/api/users-progress/list?user_id[]=string-invalido&perPage=10', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_filters_users_progress_by_one_lesson_id_list()
    {
        $user = $this->authenticatedUser();
        $lesson = Lesson::factory()->create();
        $lessonProgressFiltered = UserProgress::factory()->create(['lesson_id' => $lesson->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$lessonProgressFiltered], 10,8,1);

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson("/api/users-progress/list?lesson_id=$lesson->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($lessonProgressFiltered->lesson->id, $json[0]['lesson']['id']);
    }

    #[Test]
    public function it_filters_users_progress_by_multiple_lesson_id_list()
    {
        $user = $this->authenticatedUser();
        $lesson1 = Lesson::factory()->create();
        $lesson2 = Lesson::factory()->create();
        $userProgress1 = UserProgress::factory()->create(['lesson_id' => $lesson1->id]);
        $userProgress2 = UserProgress::factory()->create(['lesson_id' => $lesson2->id]);
        UserProgress::factory()->create();

        $paginated = new LengthAwarePaginator([$userProgress1, $userProgress2], 10,8,1);

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson("/api/users-progress/list?lesson_id[]=$lesson1->id&lesson_id[]=$lesson2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($userProgress1->lesson->id, $json[0]['lesson']['id']);
        $this->assertEquals($userProgress2->lesson->id, $json[1]['lesson']['id']);
    }

    #[Test]
    public function it_fails_filters_users_progress_by_lesson_id_list()
    {
        $user = $this->authenticatedUser();
        $lesson1 = Lesson::factory()->create();
        $lesson2 = Lesson::factory()->create();
        UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldNotReceive('list');

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson("/api/users-progress/list?lesson_id[]=$lesson1->name&lesson_id[]=$lesson2->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The lesson id must be an integer or an array of integers.']);
    }

    #[Test]
    public function it_returns_correct_data_types_for_user_progress_find_by_id()
    {
        $user = $this->authenticatedUser();
        $userProgress = UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('show')
            ->once()
            ->andReturn($userProgress);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->getJson("/api/users-progress/{$userProgress->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['user']);
        $this->assertIsArray($json['lesson']);
        $this->assertIsBool((bool)$json['is_completed']);
        $this->assertTrue(is_string($json['completed_at']) || is_null($json['completed_at']));
    }

    #[Test]
    public function it_returns_404_for_non_existent_user_progress_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        UserProgress::factory()->create();

        $response = $this->actingAs($user)->getJson("/api/users-progress/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_user_progress_and_returns_correct_structure()
    {
        Event::fake([ActivityStoreEvent::class]);
        // Admin não recebe injeção — envia todos os campos required explicitamente
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $mockUser = User::factory()->create();
        $lesson = Lesson::factory()->create();

        $userProgress = UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('create')
            ->once()
            ->andReturn($userProgress);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($admin)->postJson('/api/users-progress/create', [
            'user_id' => $mockUser->id,
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'lesson_id' => $lesson->id,
            'is_completed' => false,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'lesson',
                'is_completed',
                'completed_at'
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['user']);
        $this->assertIsArray($json['lesson']);
        $this->assertIsBool((bool)$json['is_completed']);
        $this->assertTrue(is_string($json['completed_at']) || is_null($json['completed_at']));
    }

    #[Test]
    public function it_student_create_ignores_body_user_id_and_uses_authenticated_user_id()
    {
        Event::fake([ActivityStoreEvent::class]);
        // Student recebe injeção — qualquer user_id no body é ignorado
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $lesson = $this->enrolledLesson($student);
        $userProgress = UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('create')
            ->once()
            ->andReturn($userProgress);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($student)->postJson('/api/users-progress/create', [
            'user_id' => 99999, // ignorado — backend injeta $student->id
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'lesson_id' => $lesson->id,
            'is_completed' => false,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_validates_lesson_id_not_exists_field_create()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $mockUser = User::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldNotReceive('create');

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($admin)->postJson('/api/users-progress/create', [
            'user_id' => $mockUser->id,
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'lesson_id' => 999,
            'is_completed' => false,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The selected lesson id is invalid.']);
    }

    #[Test]
    public function it_validates_user_progress_user_id_and_lesson_id_already_exists_create()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $lesson = Lesson::factory()->create();

        // user_id do body é sobrescrito pelo autenticado, então a duplicata precisa existir pro admin.
        UserProgress::factory()->create([
            'user_id' => $admin->id,
            'lesson_id' => $lesson->id,
        ]);

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldNotReceive('create');

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($admin)->postJson('/api/users-progress/create', [
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'lesson_id' => $lesson->id,
            'is_completed' => false,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals('The user id has already been taken. (and 1 more error)', $json['message']);
    }

    #[Test]
    public function it_updates_user_progress_and_returns_correct_structure()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();

        $userProgress = UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('update')
            ->once()
            ->andReturn($userProgress);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->patchJson("/api/users-progress/$userProgress->id", [
            'user_id' => User::factory()->create()->id,
            'lesson_id' => Lesson::factory()->create()->id,
            'is_complete' => true,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(201);
        $response->assertJsonStructure([
            'data' => [
                'id',
                'user',
                'lesson',
                'is_completed',
                'completed_at'
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['user']);
        $this->assertIsArray($json['lesson']);
        $this->assertIsBool((bool)$json['is_completed']);
        $this->assertTrue(is_string($json['completed_at']) || is_null($json['completed_at']));
    }

    #[Test]
    public function it_validates_user_id_not_exists_field_update()
    {
        $user = $this->authenticatedUser();

        $userProgress = UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldNotReceive('update');

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->patchJson("/api/users-progress/$userProgress->id", [
            'user_id' => 999,
            'lesson_id' => Lesson::factory()->create()->id,
            'is_completed' => false
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The selected user id is invalid.']);
    }

    #[Test]
    public function it_validates_lesson_id_not_exists_field_update()
    {
        $user = $this->authenticatedUser();

        $userProgress = UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldNotReceive('update');

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->patchJson("/api/users-progress/$userProgress->id", [
            'user_id' => User::factory()->create()->id,
            'lesson_id' => 999,
            'is_completed' => false
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The selected lesson id is invalid.']);
    }

    #[Test]
    public function it_validates_user_progress_user_id_and_lesson_id_already_exists_update()
    {
        $user = $this->authenticatedUser();

        $mockUser = User::factory()->create();
        $lesson = Lesson::factory()->create();

        // a combinacao (user_id, lesson_id) ja pertence a OUTRO registro; o proprio registro e ignorado na checagem
        UserProgress::factory()->create([
            'user_id' => $mockUser->id,
            'lesson_id' => $lesson->id,
        ]);
        $userProgress = UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldNotReceive('update');

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->patchJson("/api/users-progress/$userProgress->id", [
            'user_id' => $mockUser->id,
            'lesson_id' => $lesson->id
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals('The user id has already been taken. (and 1 more error)', $json['message']);
    }

    #[Test]
    public function it_deletes_user_progress_and_returns_204()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $userProgress = UserProgress::factory()->create();

        $userProgressService = Mockery::mock(UserProgressServiceInterface::class);
        $userProgressService->shouldReceive('delete')->once()->andReturn($userProgress);

        $this->app->instance(UserProgressServiceInterface::class, $userProgressService);

        $response = $this->actingAs($user)->deleteJson("/api/users-progress/{$userProgress->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/users-progress/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/users-progress/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/users-progress/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/users-progress/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_forces_user_id_to_student_on_create(): void
    {
        Event::fake([ActivityStoreEvent::class]);
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $lesson = $this->enrolledLesson($student);
        $otherUser = User::factory()->create();
        $userProgress = UserProgress::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id === $student->id;
            })
            ->andReturn($userProgress);
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($student)->postJson('/api/users-progress/create', [
            'user_id'     => $otherUser->id,
            'tenant_id'   => $tenant->id,
            'customer_id' => $customer->id,
            'lesson_id'   => $lesson->id,
            'is_completed' => false,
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

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/users-progress/list?tenant_id[]={$tenant1->id}&tenant_id[]={$tenant2->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_with_array_of_customer_ids(): void
    {
        $user = $this->authenticatedUser();
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/users-progress/list?customer_id[]={$customer1->id}&customer_id[]={$customer2->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_user_id_to_student_on_list(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $otherUser = User::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id === $student->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($student)->getJson(
            "/api/users-progress/list?user_id={$otherUser->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_customer_id_to_manager_on_list(): void
    {
        $managerCustomer = Customer::factory()->create();
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $manager->customer_id = $managerCustomer->id;
        $manager->save();

        $otherCustomer = Customer::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($manager) {
                return $dto->customer_id === $manager->customer_id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($manager)->getJson(
            "/api/users-progress/list?customer_id={$otherCustomer->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_tenant_id_to_director_on_list(): void
    {
        $directorTenant = Tenant::factory()->create();
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $director->tenant_id = $directorTenant->id;
        $director->save();

        $otherTenant = Tenant::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($director) {
                return $dto->tenant_id === $director->tenant_id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($director)->getJson(
            "/api/users-progress/list?tenant_id={$otherTenant->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_with_array_of_user_ids_as_admin(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($admin)->getJson(
            "/api/users-progress/list?user_id[]={$user1->id}&user_id[]={$user2->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_invalid_tenant_id(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            '/api/users-progress/list?tenant_id=not-an-integer',
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_fails_list_with_invalid_customer_id(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            '/api/users-progress/list?customer_id=not-an-integer',
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertStatus(422);
    }

    #[Test]
    public function it_passes_list_with_single_course_id(): void
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/users-progress/list?course_id={$course->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_with_array_of_course_ids(): void
    {
        $user = $this->authenticatedUser();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/users-progress/list?course_id[]={$course1->id}&course_id[]={$course2->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_invalid_course_id(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            '/api/users-progress/list?course_id=not-an-integer',
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The course id must be an integer or an array of integers.']);
    }

    #[Test]
    public function it_passes_list_with_single_node_id(): void
    {
        $user = $this->authenticatedUser();
        $node = Node::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/users-progress/list?node_id={$node->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_passes_list_with_array_of_node_ids(): void
    {
        $user = $this->authenticatedUser();
        $node1 = Node::factory()->create();
        $node2 = Node::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            "/api/users-progress/list?node_id[]={$node1->id}&node_id[]={$node2->id}",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();
    }

    #[Test]
    public function it_fails_list_with_invalid_node_id(): void
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldNotReceive('list');
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson(
            '/api/users-progress/list?node_id=not-an-integer',
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertStatus(422);
        $response->assertJsonFragment(['message' => 'The node id must be an integer or an array of integers.']);
    }

    #[Test]
    public function it_dispatches_activity_store_event_with_create_type_on_user_progress_create()
    {
        Event::fake([ActivityStoreEvent::class]);
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        $userProgress = UserProgress::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('create')->once()->andReturn($userProgress);
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $this->actingAs($admin)->postJson('/api/users-progress/create', [
            'user_id' => User::factory()->create()->id,
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'lesson_id' => Lesson::factory()->create()->id,
            'is_completed' => false,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(201);

        Event::assertDispatchedTimes(ActivityStoreEvent::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) =>
            $event->dto->activity_type === ActivityTypes::CREATE->value
            && $event->dto->user_progress_id === $userProgress->id
            && $event->dto->exam_attempt_id === null
            && $event->dto->payment_id === null
            && $event->dto->ip_address === '127.0.0.1'
        );
    }

    #[Test]
    public function it_dispatches_activity_store_event_with_update_type_on_user_progress_update()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $userProgress = UserProgress::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('update')->once()->andReturn($userProgress);
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $this->actingAs($user)->patchJson("/api/users-progress/$userProgress->id", [
            'user_id' => User::factory()->create()->id,
            'lesson_id' => Lesson::factory()->create()->id,
            'is_complete' => true,
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(201);

        Event::assertDispatchedTimes(ActivityStoreEvent::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) =>
            $event->dto->activity_type === ActivityTypes::UPDATE->value
            && $event->dto->user_progress_id === $userProgress->id
            && $event->dto->exam_attempt_id === null
            && $event->dto->payment_id === null
        );
    }

    #[Test]
    public function it_dispatches_activity_store_event_with_delete_type_on_user_progress_delete()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $userProgress = UserProgress::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('delete')->once()->andReturn($userProgress);
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $this->actingAs($user)->deleteJson("/api/users-progress/{$userProgress->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(204);

        Event::assertDispatchedTimes(ActivityStoreEvent::class, 1);
        Event::assertDispatched(ActivityStoreEvent::class, fn (ActivityStoreEvent $event) =>
            $event->dto->activity_type === ActivityTypes::DELETE->value
            && $event->dto->user_progress_id === $userProgress->id
        );
    }

    #[Test]
    public function it_does_not_dispatch_activity_store_event_when_user_progress_delete_fails()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('delete')->once()->andThrow(new ModelNotFoundException());
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $this->actingAs($user)->deleteJson('/api/users-progress/99999', [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ])->assertStatus(404);

        Event::assertNotDispatched(ActivityStoreEvent::class);
    }

    #[Test]
    public function it_does_not_dispatch_activity_store_event_when_user_progress_update_validation_fails()
    {
        Event::fake([ActivityStoreEvent::class]);
        $user = $this->authenticatedUser();
        $userProgress = UserProgress::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldNotReceive('update');
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $this->actingAs($user)->patchJson("/api/users-progress/$userProgress->id", [
            'lesson_id' => 'not-an-integer',
        ], ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])->assertStatus(422);

        Event::assertNotDispatched(ActivityStoreEvent::class);
    }

    /** Aula de um curso em que o usuário está matriculado. */
    private function enrolledLesson(User $user): Lesson
    {
        $lesson = Lesson::factory()->create();
        $lesson->node->course->users()->attach($user->id);

        return $lesson;
    }

    private function createPayload(array $overrides = [], ?User $enrolled = null): array
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

        return array_merge([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'lesson_id' => ($enrolled ? $this->enrolledLesson($enrolled) : Lesson::factory()->create())->id,
            'is_completed' => false,
        ], $overrides);
    }

    #[Test]
    public function it_does_not_require_is_completed_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $payload = $this->createPayload([], $student);
        unset($payload['is_completed']);

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('create')->once()->andReturn(UserProgress::factory()->create());
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $this->actingAs($student)
            ->postJson('/api/users-progress/create', $payload, ['Accept' => 'application/json', 'Content-Type' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertStatus(201);
    }

    #[Test]
    public function it_rejects_a_non_boolean_is_completed_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldNotReceive('create');
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $this->actingAs($student)
            ->postJson('/api/users-progress/create', $this->createPayload(['is_completed' => 'abc'], $student), ['Accept' => 'application/json', 'Content-Type' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertStatus(422);
    }

    #[Test]
    public function it_rejects_completed_at_sent_by_the_client_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldNotReceive('create');
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $response = $this->actingAs($student)
            ->postJson('/api/users-progress/create', $this->createPayload(['completed_at' => now()->toDateTimeString()], $student), ['Accept' => 'application/json', 'Content-Type' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(422);
        $this->assertArrayHasKey('completed_at', $response->json('data.error'));
    }

    #[Test]
    public function it_accepts_an_integer_progress_time_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $userProgress = UserProgress::factory()->create();

        $service = Mockery::mock(UserProgressServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->progress_time === 90 && $dto->is_completed === true)
            ->andReturn($userProgress);
        $this->app->instance(UserProgressServiceInterface::class, $service);

        $this->actingAs($student)
            ->postJson('/api/users-progress/create', $this->createPayload(['progress_time' => 90, 'is_completed' => true], $student), ['Accept' => 'application/json', 'Content-Type' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertStatus(201);
    }
}
