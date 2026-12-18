<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\User;
use App\Models\UserWishList;
use App\Services\Contracts\User\UserWishListServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserWishListControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_wish_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();
        $wishLists = UserWishList::factory()->count(15)->create();
        $paginated = new LengthAwarePaginator($wishLists->take(10), 10, 10, 1);

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/user-wish-lists/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'user',
                    'course',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $item) {
            $this->assertIsArray($item['user']);
            $this->assertIsArray($item['course']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $wishLists = UserWishList::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($wishLists->take(8), 10, 8, 1);

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/user-wish-lists/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_wish_lists_by_user_id_list()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();
        $wishListFiltered = UserWishList::factory()->create(['user_id' => $targetUser->id]);
        UserWishList::factory()->create();

        $paginated = new LengthAwarePaginator([$wishListFiltered], 1, 10, 1);

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/user-wish-lists/list?user_id=$targetUser->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($wishListFiltered->user->id, $json[0]['user']['id']);
    }

    #[Test]
    public function it_fails_filters_wish_lists_by_invalid_user_id_list()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('list');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/user-wish-lists/list?user_id=not-an-integer', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_filters_wish_lists_by_one_course_id_list()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();
        $wishListFiltered = UserWishList::factory()->create(['course_id' => $course->id]);
        UserWishList::factory()->create();

        $paginated = new LengthAwarePaginator([$wishListFiltered], 1, 10, 1);

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/user-wish-lists/list?course_id=$course->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($wishListFiltered->course->id, $json[0]['course']['id']);
    }

    #[Test]
    public function it_filters_wish_lists_by_multiple_course_id_list()
    {
        $user = $this->authenticatedUser();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $wishList1 = UserWishList::factory()->create(['course_id' => $course1->id]);
        $wishList2 = UserWishList::factory()->create(['course_id' => $course2->id]);
        UserWishList::factory()->create();

        $paginated = new LengthAwarePaginator([$wishList1, $wishList2], 2, 10, 1);

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/user-wish-lists/list?course_id[]=$course1->id&course_id[]=$course2->id", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($wishList1->course->id, $json[0]['course']['id']);
        $this->assertEquals($wishList2->course->id, $json[1]['course']['id']);
    }

    #[Test]
    public function it_fails_filters_wish_lists_by_invalid_course_id_list()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('list');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/user-wish-lists/list?course_id[]=not-an-integer', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The course id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_fails_filters_wish_lists_by_invalid_order_column_list()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('list');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/user-wish-lists/list?orderColumn=invalid_column', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The selected order column is invalid.');
    }

    #[Test]
    public function it_fails_filters_wish_lists_by_invalid_order_direction_list()
    {
        $user = $this->authenticatedUser();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('list');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson('/api/user-wish-lists/list?orderDirection=INVALID', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The selected order direction is invalid.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_wish_list_find_by_id()
    {
        $user = $this->authenticatedUser();
        $wishList = UserWishList::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('show')
            ->once()
            ->andReturn($wishList);

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->getJson("/api/user-wish-lists/{$wishList->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'user',
                'course',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsArray($json['user']);
        $this->assertIsArray($json['course']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_wish_list_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/user-wish-lists/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_wish_list_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();
        $course = Course::factory()->create();
        $wishList = UserWishList::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->andReturn($wishList);

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson('/api/user-wish-lists/create', [
            'user_id' => $targetUser->id,
            'course_id' => $course->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'user',
                'course',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsArray($json['user']);
        $this->assertIsArray($json['course']);
    }

    #[Test]
    public function it_validates_user_id_is_required_create()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('create');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/user-wish-lists/create', [
            'course_id' => $course->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($this->missingRequiredField('user_id'), $response->json()['data']['message']);
    }

    #[Test]
    public function it_validates_course_id_is_required_create()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('create');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/user-wish-lists/create', [
            'user_id' => $targetUser->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($this->missingRequiredField('course_id'), $response->json()['data']['message']);
    }

    #[Test]
    public function it_validates_user_id_not_exists_create()
    {
        $user = $this->authenticatedUser();
        $course = Course::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('create');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/user-wish-lists/create', [
            'user_id' => 99999,
            'course_id' => $course->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($this->invalidFieldMessage('user_id'), $response->json()['data']['message']);
    }

    #[Test]
    public function it_validates_course_id_not_exists_create()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('create');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/user-wish-lists/create', [
            'user_id' => $targetUser->id,
            'course_id' => 99999,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($this->invalidFieldMessage('course_id'), $response->json()['data']['message']);
    }

    #[Test]
    public function it_validates_user_id_and_course_id_already_taken_create()
    {
        $user = $this->authenticatedUser();
        $targetUser = User::factory()->create();
        $course = Course::factory()->create();
        UserWishList::factory()->create([
            'user_id' => $targetUser->id,
            'course_id' => $course->id,
        ]);

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldNotReceive('create');

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->postJson('/api/user-wish-lists/create', [
            'user_id' => $targetUser->id,
            'course_id' => $course->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals('The user id has already been taken. (and 1 more error)', $response->json()['data']['message']);
    }

    #[Test]
    public function it_deletes_wish_list_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $wishList = UserWishList::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('delete')->once();

        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($user)->deleteJson("/api/user-wish-lists/{$wishList->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/user-wish-lists/list', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/user-wish-lists/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/user-wish-lists/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/user-wish-lists/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_forces_user_id_to_authenticated_non_admin_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $otherUser = User::factory()->create();
        $course = Course::factory()->create();
        $wishList = UserWishList::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id === $student->id;
            })
            ->andReturn($wishList);
        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($student)->postJson('/api/user-wish-lists/create', [
            'user_id'   => $otherUser->id,
            'course_id' => $course->id,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_user_id_for_admin_on_create(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();
        $course = Course::factory()->create();
        $wishList = UserWishList::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->user_id === $targetUser->id;
            })
            ->andReturn($wishList);
        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($admin)->postJson('/api/user-wish-lists/create', [
            'user_id'   => $targetUser->id,
            'course_id' => $course->id,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_user_id_to_authenticated_non_admin_on_list(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $otherUser = User::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->user_id === $student->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($student)->getJson("/api/user-wish-lists/list?user_id={$otherUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_user_id_for_admin_on_list(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();

        $service = Mockery::mock(UserWishListServiceInterface::class);
        $service->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->user_id === $targetUser->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(UserWishListServiceInterface::class, $service);

        $response = $this->actingAs($admin)->getJson("/api/user-wish-lists/list?user_id={$targetUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }
}
