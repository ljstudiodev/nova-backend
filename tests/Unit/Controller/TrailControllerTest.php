<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Trail;
use App\Models\User;
use App\Services\Contracts\TrailServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class TrailControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_trail_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $trail = Trail::factory()->count(15)->create();

        $paginated = new LengthAwarePaginator($trail->take(10), 10,10,1);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/trails/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'name',
                    'created_by',
                    'courses',
                    'created_at'
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $trail) {
            $this->assertIsInt($trail['id']);
            $this->assertIsString($trail['name']);
            $this->assertIsArray($trail['created_by']);
            $this->assertIsArray($trail['courses']);
            $this->assertIsString($trail['created_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $trail = Trail::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($trail->take(8), 10,8,1);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->getJson('/api/trails/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_by_one_created_by_trails_list()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();
        $trailFiltered = Trail::factory()->create(['created_by' => $userMock->id]);
        Trail::factory()->create();

        $paginated = new LengthAwarePaginator([$trailFiltered], 10,8,1);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->getJson("/api/trails/list?created_by=$userMock->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($trailFiltered->creator->id, $json[0]['created_by']['id']);
    }

    #[Test]
    public function it_filters_by_multiple_created_by_trails_list()
    {
        $user = $this->authenticatedUser();
        $userMock1 = User::factory()->create();
        $userMock2 = User::factory()->create();

        $trail1 = Trail::factory()->create(['created_by' => $userMock1->id]);
        $trail2 = Trail::factory()->create(['created_by' => $userMock2->id]);
        Trail::factory()->create();

        $paginated = new LengthAwarePaginator([$trail1, $trail2], 10,8,1);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->getJson("/api/trails/list?created_by[]=$userMock1->id&created_by[]=$userMock2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($trail1->creator->id, $json[0]['created_by']['id']);
        $this->assertEquals($trail2->creator->id, $json[1]['created_by']['id']);
    }

    #[Test]
    public function it_fails_filters_by_created_by_trails_list()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldNotReceive('list');

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->getJson("/api/trails/list?created_by=$userMock->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The created by must be an integer or an array of integers.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_trail_find_by_id()
    {
        $user = $this->authenticatedUser();
        $trail = Trail::factory()->create();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('show')
            ->once()
            ->andReturn($trail);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->getJson("/api/trails/{$trail->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $json = $response->json()['data'];

        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsArray($json['created_by']);
        $this->assertIsArray($json['courses']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_trail_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/trails/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_trail_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $mockUser = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $trail = Trail::factory()->create(['name' => 'New Trail']);
        $trail->courses()->sync([
            [
                'course_id' => $course1->id,
                'order' => 1
            ],
            [
                'course_id' => $course2->id,
                'order' => 2
            ]
        ]);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('create')
            ->once()
            ->andReturn($trail);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson('/api/trails/create', [
            'name' => 'New Trail',
            'created_by' => $mockUser->id,
            'is_public' => true,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1
                ],
                [
                    'course_id' => $course2->id,
                    'order' => 2
                ]
            ],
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
                'created_by',
                'courses',
                'created_at'
            ]
        ]);
        $response->assertJsonFragment(['name' => 'New Trail']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsArray($json['created_by']);
        $this->assertIsArray($json['courses']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_validates_required_field_create()
    {
        $user = $this->authenticatedUser();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldNotReceive('create');

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->postJson('/api/trails/create', [
            'name' => null,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_overrides_invalid_created_by_with_authenticated_user_on_create()
    {
        $user = $this->authenticatedUser();

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $trail = Trail::factory()->create(['created_by' => $user->id]);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($user) {
                return $dto->created_by === $user->id;
            })
            ->andReturn($trail);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        // created_by inexistente é ignorado — prepareForValidation sempre sobrescreve com Auth::id()
        $response = $this->actingAs($user)->postJson('/api/trails/create', [
            'name' => 'New Trail',
            'created_by' => 5,
            'is_public' => true,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1
                ],
                [
                    'course_id' => $course2->id,
                    'order' => 2
                ]
            ],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_validates_course_not_exists_create()
    {
        $user = $this->authenticatedUser();

        $userMock = User::factory()->create(['id' => 10]);

        Course::factory()->create(['id' => 1]);
        Course::factory()->create(['id' => 2]);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldNotReceive('create');
        Trail::factory()->create(['name' => 'New Trail']);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->postJson('/api/trails/create', [
            'name' => 'New Trail',
            'created_by' => $userMock->id,
            'is_public' => true,
            'courses' => [
                [
                    'course_id' => 2,
                    'order' => 1
                ],
                [
                    'course_id' => 3,
                    'order' => 2
                ]
            ],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals('The selected courses.1.course_id is invalid.', $json['message']);
    }


    #[Test]
    public function it_validates_created_by_and_name_not_unique_create()
    {
        $user = $this->authenticatedUser();

        $trailName = 'Existing Trail';

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldNotReceive('create');
        // created_by é sempre o autenticado, então a colisão de unicidade precisa ser com o próprio $user
        Trail::factory()->create([
            'name' => $trailName,
            'created_by' => $user->id,
        ]);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->postJson('/api/trails/create', [
            'name' => $trailName,
            'courses' => [
                [
                    'course_id' => Course::factory()->create()->id,
                    'order' => 1
                ],
                [
                    'course_id' => Course::factory()->create()->id,
                    'order' => 2
                ]
            ],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_updates_trail_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $userMock = User::factory()->create();

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $trail = Trail::factory()->create([
            'name' => 'Trail Old',
            'created_by' => $userMock->id,
        ]);
        $trail->name = 'Trail Update';
        $trail->courses()->sync([
            $course1->id => ['order' => 1],
            $course2->id => ['order' => 2],
        ]);
        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('update')
            ->once()
            ->andReturn($trail);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->patchJson("/api/trails/{$trail->id}", [
            'name' => 'Trail Update',
            'created_by' => $userMock->id,
            'is_public' => true,
            'courses' => [
                [
                    'course_id' => Course::factory()->create()->id,
                    'order' => 1
                ],
                [
                    'course_id' => Course::factory()->create()->id,
                    'order' => 2
                ]
            ],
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
                'created_by',
                'courses',
                'created_at'
            ]
        ]);
        $response->assertJsonFragment(['name' => 'Trail Update']);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertIsString($json['name']);
        $this->assertIsArray($json['created_by']);
        $this->assertIsArray($json['courses']);
        $this->assertIsString($json['created_at']);
    }

    #[Test]
    public function it_validates_user_not_exist_update()
    {
        $user = $this->authenticatedUser();

        User::factory()->create(['id' => 10]);

        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $trail = Trail::factory()->create();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldNotReceive('update');
        Trail::factory()->create(['name' => 'New Trail']);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->patchJson("/api/trails/$trail->id", [
            'name' => 'New Trail',
            'created_by' => 5,
            'is_public' => true,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1
                ],
                [
                    'course_id' => $course2->id,
                    'order' => 2
                ]
            ],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('created_by'), $json['message']);
    }

    #[Test]
    public function it_validates_course_not_exists_update()
    {
        $user = $this->authenticatedUser();

        $userMock = User::factory()->create(['id' => 10]);

        Course::factory()->create(['id' => 1]);
        Course::factory()->create(['id' => 2]);

        $trail = Trail::factory()->create();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldNotReceive('update');
        Trail::factory()->create(['name' => 'New Trail']);

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->patchJson("/api/trails/$trail->id", [
            'name' => 'New Trail',
            'created_by' => $userMock->id,
            'is_public' => true,
            'courses' => [
                [
                    'course_id' => 2,
                    'order' => 1
                ],
                [
                    'course_id' => 3,
                    'order' => 2
                ]
            ],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals('The selected courses.1.course_id is invalid.', $json['message']);
    }


    #[Test]
    public function it_validates_created_by_and_name_not_unique_update()
    {
        $user = $this->authenticatedUser();

        $userMock = User::factory()->create();
        $trailName = 'Existing Trail';

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldNotReceive('update');
        // a combinacao (name, created_by) ja pertence a OUTRO registro; o proprio registro e ignorado na checagem
        Trail::factory()->create([
            'name' => $trailName,
            'created_by' => $userMock->id,
        ]);
        $trail = Trail::factory()->create();

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->patchJson("/api/trails/$trail->id", [
            'name' => $trailName,
            'created_by' => $userMock->id,
            'courses' => [
                [
                    'course_id' => Course::factory()->create()->id,
                    'order' => 1
                ],
                [
                    'course_id' => Course::factory()->create()->id,
                    'order' => 2
                ]
            ],
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_deletes_trail_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $trail = Trail::factory()->create();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('delete')->once();

        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($user)->deleteJson("/api/trails/{$trail->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/trails/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/trails/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/trails/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->patchJson("/api/trails/1", [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/trails/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_forces_created_by_to_authenticated_non_admin_on_create(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $otherUser = User::factory()->create();
        $trail = Trail::factory()->create(['created_by' => $trainer->id]);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($trainer) {
                return $dto->created_by === $trainer->id;
            })
            ->andReturn($trail);
        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($trainer)->postJson('/api/trails/create', [
            'name'       => 'Trainer Trail',
            'created_by' => $otherUser->id,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_created_by_to_authenticated_user_for_admin_on_create(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();
        $trail = Trail::factory()->create(['created_by' => $admin->id]);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($admin) {
                return $dto->created_by === $admin->id;
            })
            ->andReturn($trail);
        $this->app->instance(TrailServiceInterface::class, $trailService);

        // Admin tenta setar created_by de outro usuário, mas prepareForValidation sempre sobrescreve com Auth::id()
        $response = $this->actingAs($admin)->postJson('/api/trails/create', [
            'name'       => 'Admin Trail',
            'created_by' => $targetUser->id,
            'is_public'  => true,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_is_public_false_for_non_admin_on_update(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $trail = Trail::factory()->create(['created_by' => $trainer->id, 'is_public' => false]);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('update')
            ->once()
            ->withArgs(fn ($dto) => $dto->is_public === false)
            ->andReturn($trail);
        $this->app->instance(TrailServiceInterface::class, $trailService);

        // Trainer manda is_public=true, mas prepareForValidation sempre sobrescreve com false.
        $response = $this->actingAs($trainer)->patchJson("/api/trails/{$trail->id}", [
            'name' => 'Trainer Trail Updated',
            'is_public' => true,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_force_is_public_for_admin_on_update(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $trail = Trail::factory()->create(['created_by' => $admin->id, 'is_public' => false]);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('update')
            ->once()
            ->withArgs(fn ($dto) => $dto->is_public === true)
            ->andReturn($trail);
        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($admin)->patchJson("/api/trails/{$trail->id}", [
            'name' => 'Admin Trail Updated',
            'is_public' => true,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_created_by_to_authenticated_non_admin_on_list(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $otherUser = User::factory()->create();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($trainer) {
                return $dto->created_by === $trainer->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($trainer)->getJson("/api/trails/list?created_by={$otherUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_created_by_for_admin_on_list(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->created_by === $targetUser->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(TrailServiceInterface::class, $trailService);

        $response = $this->actingAs($admin)->getJson("/api/trails/list?created_by={$targetUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_rejects_is_public_on_the_private_list(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldNotReceive('list');
        $this->app->instance(TrailServiceInterface::class, $trailService);

        $this->actingAs($user)
            ->getJson('/api/trails/list?is_public=1', ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertStatus(422);
    }

    #[Test]
    public function it_forces_is_public_true_on_the_public_list(): void
    {
        $user = $this->authenticatedUser(RoleNames::TRAINER->value);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->is_public === true)
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(TrailServiceInterface::class, $trailService);

        // O cliente não consegue pedir trilhas privadas: prepareForValidation sempre sobrescreve com true.
        $this->actingAs($user)
            ->getJson('/api/trails/public-list?is_public=0', ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertSuccessful();
    }

    #[Test]
    public function it_does_not_force_created_by_on_the_public_list_for_non_admin(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->created_by === null && $dto->is_public === true)
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(TrailServiceInterface::class, $trailService);

        $this->actingAs($trainer)
            ->getJson('/api/trails/public-list', ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertSuccessful();
    }

    #[Test]
    public function it_allows_filtering_the_public_list_by_created_by(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $author = User::factory()->create();

        $trailService = Mockery::mock(TrailServiceInterface::class);
        $trailService->shouldReceive('list')
            ->once()
            ->withArgs(fn ($dto) => $dto->created_by === $author->id)
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(TrailServiceInterface::class, $trailService);

        $this->actingAs($trainer)
            ->getJson("/api/trails/public-list?created_by={$author->id}", ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'])
            ->assertSuccessful();
    }

    #[Test]
    public function it_requires_authentication_on_the_public_list(): void
    {
        $this->getJson('/api/trails/public-list', ['Accept' => 'application/json'])->assertStatus(401);
    }

    #[Test]
    public function the_public_list_returns_public_trails_of_other_users_and_hides_private_ones(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $other = User::factory()->create();
        $othersPublic = Trail::factory()->create(['created_by' => $other->id, 'is_public' => true]);
        Trail::factory()->create(['created_by' => $other->id, 'is_public' => false]);
        $ownPublic = Trail::factory()->create(['created_by' => $trainer->id, 'is_public' => true]);
        Trail::factory()->create(['created_by' => $trainer->id, 'is_public' => false]);

        $response = $this->actingAs($trainer)->getJson('/api/trails/public-list', ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$othersPublic->id, $ownPublic->id], $ids);
    }

    #[Test]
    public function the_private_list_returns_only_the_own_trails_for_non_admin(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $other = User::factory()->create();
        Trail::factory()->create(['created_by' => $other->id, 'is_public' => true]);
        $ownPublic = Trail::factory()->create(['created_by' => $trainer->id, 'is_public' => true]);
        $ownPrivate = Trail::factory()->create(['created_by' => $trainer->id, 'is_public' => false]);

        $response = $this->actingAs($trainer)->getJson('/api/trails/list', ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
        $ids = collect($response->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$ownPublic->id, $ownPrivate->id], $ids);
    }

    #[Test]
    public function the_list_returns_the_courses_ordered_with_their_order(): void
    {
        $user = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $trail = Trail::factory()->create(['created_by' => $user->id]);
        $first = Course::factory()->create();
        $second = Course::factory()->create();
        $third = Course::factory()->create();
        // Anexados fora de ordem para provar que a leitura ordena pelo pivot.
        $trail->courses()->attach([
            $third->id => ['order' => 3],
            $first->id => ['order' => 1],
            $second->id => ['order' => 2],
        ]);

        $response = $this->actingAs($user)->getJson('/api/trails/list', ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
        $courses = collect($response->json('data'))->firstWhere('id', $trail->id)['courses'];
        $this->assertSame([$first->id, $second->id, $third->id], array_column($courses, 'id'));
        $this->assertSame([1, 2, 3], array_column($courses, 'order'));
    }

    #[Test]
    public function the_show_returns_the_courses_ordered_with_their_order(): void
    {
        $user = $this->authenticatedUser(RoleNames::DEVELOPER->value);
        $trail = Trail::factory()->create(['created_by' => $user->id]);
        $a = Course::factory()->create();
        $b = Course::factory()->create();
        $trail->courses()->attach([
            $a->id => ['order' => 2],
            $b->id => ['order' => 1],
        ]);

        $response = $this->actingAs($user)->getJson("/api/trails/{$trail->id}", ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $response->assertSuccessful();
        $courses = $response->json('data.courses');
        $this->assertSame([$b->id, $a->id], array_column($courses, 'id'));
        $this->assertSame([1, 2], array_column($courses, 'order'));
        $this->assertArrayNotHasKey('order', $response->json('data'));
    }

    #[Test]
    public function the_public_list_also_returns_the_courses_with_their_order(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $trail = Trail::factory()->create(['created_by' => User::factory()->create()->id, 'is_public' => true]);
        $a = Course::factory()->create();
        $b = Course::factory()->create();
        $trail->courses()->attach([
            $a->id => ['order' => 2],
            $b->id => ['order' => 1],
        ]);

        $response = $this->actingAs($trainer)->getJson('/api/trails/public-list', ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']);

        $courses = collect($response->json('data'))->firstWhere('id', $trail->id)['courses'];
        $this->assertSame([$b->id, $a->id], array_column($courses, 'id'));
        $this->assertSame([1, 2], array_column($courses, 'order'));
    }
}
