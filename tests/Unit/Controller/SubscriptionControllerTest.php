<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Course;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Contracts\SubscriptionServiceInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class SubscriptionControllerTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_subscription_list_and_default_paginate_qtd()
    {
        $user = $this->authenticatedUser();

        $subscription = Subscription::factory()->count(15)->create();

        $paginated = new LengthAwarePaginator($subscription->take(10), 10,10,1);

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson('/api/subscriptions/list', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                '*' => [
                    'id',
                    'subscriber',
                    'publisher',
                    'reason',
                    'created_at',
                    'updated_at',
                ]
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $subscription) {
            $this->assertIsInt($subscription['id']);
            $this->assertIsArray($subscription['subscriber']);
            $this->assertIsArray($subscription['publisher']);
            $this->assertIsString($subscription['reason']);
            $this->assertIsString($subscription['created_at']);
            $this->assertIsString($subscription['updated_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $user = $this->authenticatedUser();
        $subscription = Subscription::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($subscription->take(8), 10,8,1);

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson('/api/subscriptions/list?perPage=8', [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_subscriptions_by_one_subscriber_id_list()
    {
        $user = $this->authenticatedUser();
        $subscriber = User::factory()->create();
        $subscriptionFiltered = Subscription::factory()->create(['subscriber_id' => $subscriber->id]);
        Subscription::factory()->create();

        $paginated = new LengthAwarePaginator([$subscriptionFiltered], 10,8,1);

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?subscriber_id=$subscriber->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($subscriptionFiltered->subscriber->id, $json[0]['subscriber']['id']);
    }

    #[Test]
    public function it_filters_subscriptions_by_multiple_subscriber_id_list()
    {
        $user = $this->authenticatedUser();
        $subscriber1 = User::factory()->create();
        $subscriber2 = Course::factory()->create();
        $subscription1 = Subscription::factory()->create(['subscriber_id' => $subscriber1->id]);
        $subscription2 = Subscription::factory()->create(['subscriber_id' => $subscriber2->id]);

        $paginated = new LengthAwarePaginator([$subscription1, $subscription2], 10,8,1);

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?subscriber_id[]=$subscriber1->id&course_id[]~=$subscriber2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($subscription1->subscriber->id, $json[0]['subscriber']['id']);
        $this->assertEquals($subscription2->subscriber->id, $json[1]['subscriber']['id']);
    }

    #[Test]
    public function it_fails_filters_subscriptions_by_subscriber_id_list()
    {
        $user = $this->authenticatedUser();
        $subscriber1 = User::factory()->create();
        $subscriber2 = User::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('list');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?subscriber_id[]=$subscriber1->name&subscriber_id[]=$subscriber2->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The subscriber id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_subscriptions_by_one_publisher_id_list()
    {
        $user = $this->authenticatedUser();
        $publisher = User::factory()->create();
        $subscriptionFiltered = Subscription::factory()->create(['publisher_id' => $publisher->id]);
        Subscription::factory()->create();

        $paginated = new LengthAwarePaginator([$subscriptionFiltered], 10,8,1);

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?publisher_id=$publisher->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($subscriptionFiltered->publisher->id, $json[0]['publisher']['id']);
    }

    #[Test]
    public function it_filters_subscriptions_by_multiple_publisher_id_list()
    {
        $user = $this->authenticatedUser();
        $publisher1 = User::factory()->create();
        $publisher2 = Course::factory()->create();
        $subscription1 = Subscription::factory()->create(['publisher_id' => $publisher1->id]);
        $subscription2 = Subscription::factory()->create(['publisher_id' => $publisher2->id]);

        $paginated = new LengthAwarePaginator([$subscription1, $subscription2], 10,8,1);

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?publisher_id[]=$publisher1->id&course_id[]=$publisher2->id&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($subscription1->publisher->id, $json[0]['publisher']['id']);
        $this->assertEquals($subscription2->publisher->id, $json[1]['publisher']['id']);
    }

    #[Test]
    public function it_fails_filters_subscriptions_by_publisher_id_list()
    {
        $user = $this->authenticatedUser();
        $publisher1 = User::factory()->create();
        $publisher2 = User::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('list');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?publisher_id[]=$publisher1->name&publisher_id[]=$publisher2->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The publisher id must be an integer or an array of integers.');
    }

    #[Test]
    public function it_filters_subscriptions_by_one_subscription_reason_list()
    {
        $user = $this->authenticatedUser();
        $reason = SubscriptionReasons::COURSE_ENROLLMENT;
        $subscriptionFiltered = Subscription::factory()->create(['reason' => $reason->value]);
        Subscription::factory()->create();

        $paginated = new LengthAwarePaginator([$subscriptionFiltered], 10,8,1);

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?reason=$reason->value&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(1, $json);
        $this->assertEquals($subscriptionFiltered->reason->value, $json[0]['reason']);
    }

    #[Test]
    public function it_filters_subscriptions_by_multiple_subscription_reason_list()
    {
        $user = $this->authenticatedUser();
        $reason1 = SubscriptionReasons::COURSE_ENROLLMENT->value;
        $reason2 = SubscriptionReasons::ADMIN_GLOBAL->value;
        $subscription1 = Subscription::factory()->create(['reason' => $reason1]);
        $subscription2 = Subscription::factory()->create(['reason' => $reason2]);

        $paginated = new LengthAwarePaginator([$subscription1, $subscription2], 10,8,1);

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?reason[]=$reason1&reason[]=$reason2&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(200);
        $json = $response->json()['data'];
        $this->assertCount(2, $json);
        $this->assertEquals($subscription1->reason->value, $json[0]['reason']);
        $this->assertEquals($subscription2->reason->value, $json[1]['reason']);
    }

    #[Test]
    public function it_fails_filters_subscriptions_by_subscription_reason_list()
    {
        $user = $this->authenticatedUser();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('list');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/list?reason=random->name&perPage=10", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $this->assertEquals($response->json()['data']['message'], 'The reason must be a subscription reason or an array of subscription reasons.');
    }

    #[Test]
    public function it_returns_correct_data_types_for_subscription_find_by_id()
    {
        $user = $this->authenticatedUser();
        $subscription = Subscription::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('show')
            ->once()
            ->andReturn($subscription);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/{$subscription->id}", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'subscriber',
                'publisher',
                'reason',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['subscriber']);
        $this->assertIsArray($json['publisher']);
        $this->assertIsString($json['reason']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_returns_404_for_non_existent_subscription_find_by_id()
    {
        $user = $this->authenticatedUser();
        $randomId = random_int(10000, 99999);

        $response = $this->actingAs($user)->getJson("/api/subscriptions/$randomId", [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(404);
    }

    #[Test]
    public function it_creates_subscription_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $subscriber = User::factory()->create();
        $publisher = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('create')
            ->once()
            ->andReturn($subscription);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $this->withoutExceptionHandling();
        $response = $this->actingAs($user)->postJson('/api/subscriptions/create', [
            'subscriber_id' => $subscriber->id,
            'publisher_id' => $publisher->id,
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'subscriber',
                'publisher',
                'reason',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsArray($json);
        $this->assertIsInt($json['id']);
        $this->assertIsArray($json['subscriber']);
        $this->assertIsArray($json['publisher']);
        $this->assertIsString($json['reason']);
        $this->assertIsString($json['created_at']);
        $this->assertIsString($json['updated_at']);
    }

    #[Test]
    public function it_validates_subscriber_not_exists_create()
    {
        $user = $this->authenticatedUser();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('create');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->postJson('/api/subscriptions/create', [
            'subscriber_id' => 99,
            'publisher_id' => User::factory()->create()->id,
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('subscriber_id'), $json['message']);
    }

    #[Test]
    public function it_validates_publisher_not_exists_create()
    {
        $user = $this->authenticatedUser();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('create');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->postJson('/api/subscriptions/create', [
            'subscriber_id' => User::factory()->create()->id,
            'publisher_id' => 99,
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('publisher_id'), $json['message']);
    }

    #[Test]
    public function it_validates_reason_not_valid_create()
    {
        $user = $this->authenticatedUser();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('create');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->postJson('/api/subscriptions/create', [
            'subscriber_id' => User::factory()->create()->id,
            'publisher_id' => User::factory()->create()->id,
            'reason' => 'random',
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('reason'), $json['message']);
    }

    #[Test]
    public function it_updates_subscription_and_returns_correct_structure()
    {
        $user = $this->authenticatedUser();
        $subscription = Subscription::factory()->create([
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT->value,
        ]);

        $subscription->reason = SubscriptionReasons::ADMIN_GLOBAL->value;
        $subscription->name = 'Node Update';

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('update')
            ->once()
            ->andReturn($subscription);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->patchJson("/api/subscriptions/{$subscription->id}", [
            'reason' => SubscriptionReasons::ADMIN_GLOBAL->value,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
        $response->assertJsonStructure([
            'data' => [
                'id',
                'subscriber',
                'publisher',
                'reason',
                'created_at',
                'updated_at',
            ]
        ]);

        $json = $response->json()['data'];
        $this->assertIsInt($json['id']);
        $this->assertEquals(SubscriptionReasons::ADMIN_GLOBAL->value, $json['reason']);
    }

    #[Test]
    public function it_validates_subscriber_not_exists_update()
    {
        $subscription = Subscription::factory()->create();
        $user = $this->authenticatedUser();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('update');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->patchJson("/api/subscriptions/{$subscription->id}", [
            'subscriber_id' => 99
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('subscriber_id'), $json['message']);
    }

    #[Test]
    public function it_validates_publisher_not_exists_update()
    {
        $subscription = Subscription::factory()->create();
        $user = $this->authenticatedUser();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('update');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->patchJson("/api/subscriptions/{$subscription->id}", [
            'publisher_id' => 99
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals($this->invalidFieldMessage('publisher_id'), $json['message']);
    }

    #[Test]
    public function it_validates_publisher_and_subscriber_not_unique_update()
    {
        $subscriber = User::factory()->create();
        $publisher = User::factory()->create();
        Subscription::factory()->create([
            'publisher_id' => $publisher->id,
            'subscriber_id' => $subscriber->id,
        ]);
        $subscription = Subscription::factory()->create();
        $user = $this->authenticatedUser();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldNotReceive('update');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->patchJson("/api/subscriptions/{$subscription->id}", [
            'publisher_id' => $publisher->id,
            'subscriber_id' => $subscriber->id,
        ], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(422);
        $json = $response->json()['data'];
        $this->assertEquals('The subscriber id has already been taken. (and 1 more error)', $json['message']);
    }

    #[Test]
    public function it_deletes_subscription_and_returns_204()
    {
        $user = $this->authenticatedUser();
        $subscription = Subscription::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('delete')->once();

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($user)->deleteJson("/api/subscriptions/{$subscription->id}", [], [
            'Accept' => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertStatus(204);
        $response->assertNoContent();
    }

    #[Test]
    public function it_requires_authentication_for_all_endpoints()
    {
        $this->getJson('/api/subscriptions/list?perPage=10', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->getJson('/api/subscriptions/1', [
            'Accept' => 'application/json'
        ])->assertStatus(401);

        $this->postJson('/api/subscriptions/create', [], [
            'Accept' => 'application/json',
            'Content-Type' => 'application/json'
        ])->assertStatus(401);

        $this->deleteJson('/api/subscriptions/1', [], [
            'Accept' => 'application/json'
        ])->assertStatus(401);
    }

    #[Test]
    public function it_forces_subscriber_id_to_authenticated_non_admin_on_create(): void
    {
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $otherUser = User::factory()->create();
        $publisher = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->subscriber_id === $student->id;
            })
            ->andReturn($subscription);
        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($student)->postJson('/api/subscriptions/create', [
            'subscriber_id' => $otherUser->id,
            'publisher_id'  => $publisher->id,
            'reason'        => SubscriptionReasons::COURSE_ENROLLMENT,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_subscriber_id_for_admin_on_create(): void
    {
        $admin = $this->authenticatedUser(\App\Enums\RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();
        $publisher = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('create')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->subscriber_id === $targetUser->id;
            })
            ->andReturn($subscription);
        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($admin)->postJson('/api/subscriptions/create', [
            'subscriber_id' => $targetUser->id,
            'publisher_id'  => $publisher->id,
            'reason'        => SubscriptionReasons::COURSE_ENROLLMENT,
        ], [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_forces_subscriber_id_to_authenticated_non_admin_on_list(): void
    {
        $student = $this->authenticatedUser(\App\Enums\RoleNames::STUDENT->value);
        $otherUser = User::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($student) {
                return $dto->subscriber_id === $student->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($student)->getJson("/api/subscriptions/list?subscriber_id={$otherUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_does_not_override_subscriber_id_for_admin_on_list(): void
    {
        $admin = $this->authenticatedUser(\App\Enums\RoleNames::ADMIN->value);
        $targetUser = User::factory()->create();

        $subscriptionService = Mockery::mock(SubscriptionServiceInterface::class);
        $subscriptionService->shouldReceive('list')
            ->once()
            ->withArgs(function ($dto) use ($targetUser) {
                return $dto->subscriber_id === $targetUser->id;
            })
            ->andReturn(new LengthAwarePaginator([], 0, 10, 1));
        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionService);

        $response = $this->actingAs($admin)->getJson("/api/subscriptions/list?subscriber_id={$targetUser->id}", [
            'Accept'        => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ]);

        $response->assertSuccessful();
    }

    private function jsonHeaders(): array
    {
        return [
            'Accept'        => 'application/json',
            'Content-Type'  => 'application/json',
            'Authorization' => 'Bearer fake_jwt',
        ];
    }

    public static function forcedReasonRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'student'  => [RoleNames::STUDENT->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    public static function freeReasonRoles(): array
    {
        return [
            'admin'     => [RoleNames::ADMIN->value],
            'developer' => [RoleNames::DEVELOPER->value],
        ];
    }

    #[Test]
    #[DataProvider('forcedReasonRoles')]
    public function it_forces_reason_to_user_follow_for_non_admin_on_create(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $publisher = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->reason === SubscriptionReasons::USER_FOLLOW->value)
            ->andReturn($subscription);
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($user)->postJson('/api/subscriptions/create', [
            'subscriber_id' => $user->id,
            'publisher_id'  => $publisher->id,
            'reason'        => SubscriptionReasons::COURSE_ENROLLMENT->value,
        ], $this->jsonHeaders())->assertSuccessful();
    }

    #[Test]
    #[DataProvider('forcedReasonRoles')]
    public function it_forces_subscriber_id_to_authenticated_user_for_non_admin_on_create(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $otherUser = User::factory()->create();
        $publisher = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->subscriber_id === $user->id)
            ->andReturn($subscription);
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($user)->postJson('/api/subscriptions/create', [
            'subscriber_id' => $otherUser->id,
            'publisher_id'  => $publisher->id,
        ], $this->jsonHeaders())->assertSuccessful();
    }

    #[Test]
    public function it_defaults_reason_to_user_follow_when_omitted_for_non_admin_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $publisher = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->reason === SubscriptionReasons::USER_FOLLOW->value)
            ->andReturn($subscription);
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($student)->postJson('/api/subscriptions/create', [
            'publisher_id' => $publisher->id,
        ], $this->jsonHeaders())->assertSuccessful();
    }

    #[Test]
    #[DataProvider('freeReasonRoles')]
    public function it_accepts_any_reason_for_admin_and_developer_on_create(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscriber = User::factory()->create();
        $publisher = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldReceive('create')
            ->once()
            ->withArgs(fn ($dto) => $dto->reason === SubscriptionReasons::COURSE_ENROLLMENT->value)
            ->andReturn($subscription);
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($user)->postJson('/api/subscriptions/create', [
            'subscriber_id' => $subscriber->id,
            'publisher_id'  => $publisher->id,
            'reason'        => SubscriptionReasons::COURSE_ENROLLMENT->value,
        ], $this->jsonHeaders())->assertSuccessful();
    }

    #[Test]
    public function it_rejects_following_yourself_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldNotReceive('create');
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($student)->postJson('/api/subscriptions/create', [
            'publisher_id' => $student->id,
        ], $this->jsonHeaders())->assertStatus(422);
    }

    #[Test]
    public function it_rejects_duplicated_active_follow_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $publisher = User::factory()->create();
        Subscription::factory()->create([
            'subscriber_id' => $student->id,
            'publisher_id'  => $publisher->id,
            'reason'        => SubscriptionReasons::USER_FOLLOW->value,
        ]);

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldNotReceive('create');
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($student)->postJson('/api/subscriptions/create', [
            'publisher_id' => $publisher->id,
        ], $this->jsonHeaders())->assertStatus(422);
    }

    #[Test]
    public function it_allows_follow_again_after_the_pair_was_deleted_on_create(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $publisher = User::factory()->create();
        $existing = Subscription::factory()->create([
            'subscriber_id' => $student->id,
            'publisher_id'  => $publisher->id,
            'reason'        => SubscriptionReasons::USER_FOLLOW->value,
        ]);
        // Sem soft delete: apagar libera o par de vez.
        $existing->delete();
        $this->assertDatabaseMissing('subscriptions', ['id' => $existing->id]);

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldReceive('create')->once()->andReturn(Subscription::factory()->create());
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($student)->postJson('/api/subscriptions/create', [
            'publisher_id' => $publisher->id,
        ], $this->jsonHeaders())->assertSuccessful();
    }

    #[Test]
    #[DataProvider('forcedReasonRoles')]
    public function it_forbids_update_for_non_admin(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create(['subscriber_id' => $user->id]);

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldNotReceive('update');
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($user)->patchJson("/api/subscriptions/{$subscription->id}", [
            'reason' => SubscriptionReasons::USER_FOLLOW->value,
        ], $this->jsonHeaders())->assertStatus(403);
    }

    #[Test]
    #[DataProvider('freeReasonRoles')]
    public function it_allows_update_for_admin_and_developer(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create([
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT->value,
        ]);

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldReceive('update')->once()->andReturn($subscription);
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($user)->patchJson("/api/subscriptions/{$subscription->id}", [
            'reason' => SubscriptionReasons::ADMIN_GLOBAL->value,
        ], $this->jsonHeaders())->assertSuccessful();
    }

    #[Test]
    #[DataProvider('forcedReasonRoles')]
    public function it_allows_opt_out_of_own_subscription_of_any_reason(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldReceive('delete')->times(count(SubscriptionReasons::cases()));
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        foreach (SubscriptionReasons::cases() as $reason) {
            $subscription = Subscription::factory()->create([
                'subscriber_id' => $user->id,
                'reason'        => $reason->value,
            ]);

            $this->actingAs($user)->deleteJson("/api/subscriptions/{$subscription->id}", [], $this->jsonHeaders())
                ->assertStatus(204);
        }
    }

    #[Test]
    #[DataProvider('forcedReasonRoles')]
    public function it_forbids_delete_of_subscription_from_another_user(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create();

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldNotReceive('delete');
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($user)->deleteJson("/api/subscriptions/{$subscription->id}", [], $this->jsonHeaders())
            ->assertStatus(403);
    }

    #[Test]
    public function it_forbids_trainer_from_deleting_a_follower(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $subscription = Subscription::factory()->create(['publisher_id' => $trainer->id]);

        $service = Mockery::mock(SubscriptionServiceInterface::class);
        $service->shouldNotReceive('delete');
        $this->app->instance(SubscriptionServiceInterface::class, $service);

        $this->actingAs($trainer)->deleteJson("/api/subscriptions/{$subscription->id}", [], $this->jsonHeaders())
            ->assertStatus(403);
    }

    #[Test]
    #[DataProvider('forcedReasonRoles')]
    public function it_has_no_restore_endpoint_since_subscriptions_are_hard_deleted(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $subscription = Subscription::factory()->create(['subscriber_id' => $user->id]);

        $this->actingAs($user)->postJson("/api/subscriptions/{$subscription->id}/restore", [], $this->jsonHeaders())
            ->assertStatus(404);
    }
}
