<?php

namespace Service;

use App\DTO\Service\SubscriptionServiceDTO;
use App\Enums\SubscriptionReasons;
use App\Models\Course;
use App\Models\Subscription;
use App\Models\User;
use App\Repositories\Contracts\SubscriptionRepositoryInterface;
use App\Services\Contracts\SubscriptionServiceInterface;
use App\Services\Implementation\SubscriptionService;
use App\Validators\SubscriptionValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SubscriptionServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_subscription_list_and_default_paginate_qtd()
    {
        $subscription = Subscription::factory()->count(15)->create();

        $paginated = new LengthAwarePaginator($subscription->take(10), 10,10,1);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([]);
        $result = $service->list($dto);


        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(10, $json);
        foreach ($json as $k => $item) {
            $this->assertEquals($subscription[$k]->id, $item['id']);
            $this->assertEquals($subscription[$k]->subscriber->id, $item['subscriber']['id']);
            $this->assertEquals($subscription[$k]->publisher->id, $item['publisher']['id']);
            $this->assertEquals($subscription[$k]->reason, $item['reason']);
            $this->assertEquals($subscription[$k]->created_at, $item['created_at']);
            $this->assertEquals($subscription[$k]->updated_at, $item['updated_at']);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $subscription = Subscription::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($subscription->take(8), 10,8,1);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);
        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray(['perPage' => 8]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertIsArray($json);
        $this->assertCount(8, $json);
    }

    #[Test]
    public function it_filters_subscriptions_by_one_subscriber_id_list()
    {
        $subscriber = User::factory()->create();
        $subscriptionFiltered = Subscription::factory()->create(['subscriber_id' => $subscriber->id]);
        Subscription::factory()->create();

        $paginated = new LengthAwarePaginator([$subscriptionFiltered], 10,8,1);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => $subscriber->id,
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($subscriptionFiltered->subscriber->id, $json[0]['subscriber']['id']);
    }

    #[Test]
    public function it_filters_subscriptions_by_multiple_subscriber_id_list()
    {
        $subscriber1 = User::factory()->create();
        $subscriber2 = Course::factory()->create();
        $subscription1 = Subscription::factory()->create(['subscriber_id' => $subscriber1->id]);
        $subscription2 = Subscription::factory()->create(['subscriber_id' => $subscriber2->id]);

        $paginated = new LengthAwarePaginator([$subscription1, $subscription2], 10,8,1);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => [$subscriber1->id, $subscriber2->id],
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($subscription1->subscriber->id, $json[0]['subscriber']['id']);
        $this->assertEquals($subscription2->subscriber->id, $json[1]['subscriber']['id']);
    }

    #[Test]
    public function it_fails_filters_subscriptions_by_subscriber_id_list()
    {
        $subscriber1 = User::factory()->create();
        $subscriber2 = User::factory()->create();

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('getSubscriptions');

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => [$subscriber1->name, $subscriber2->name],
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The subscriber id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_subscriptions_by_one_publisher_id_list()
    {
        $publisher = User::factory()->create();
        $subscriptionFiltered = Subscription::factory()->create(['publisher_id' => $publisher->id]);
        Subscription::factory()->create();

        $paginated = new LengthAwarePaginator([$subscriptionFiltered], 10,8,1);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'publisher_id' => $publisher->id,
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($subscriptionFiltered->publisher->id, $json[0]['publisher']['id']);
    }

    #[Test]
    public function it_filters_subscriptions_by_multiple_publisher_id_list()
    {
        $publisher1 = User::factory()->create();
        $publisher2 = Course::factory()->create();
        $subscription1 = Subscription::factory()->create(['publisher_id' => $publisher1->id]);
        $subscription2 = Subscription::factory()->create(['publisher_id' => $publisher2->id]);

        $paginated = new LengthAwarePaginator([$subscription1, $subscription2], 10,8,1);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'publisher_id' => [$publisher1->id, $publisher2->id],
        ]);
        $result = $service->list($dto);

        $json = $result->items();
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

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('getSubscriptions');

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'publisher_id' => [$publisher1->name, $publisher2->name],
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The publisher id must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_filters_subscriptions_by_one_subscription_reason_list()
    {
        $reason = SubscriptionReasons::COURSE_ENROLLMENT;
        $subscriptionFiltered = Subscription::factory()->create(['reason' => $reason->value]);
        Subscription::factory()->create();

        $paginated = new LengthAwarePaginator([$subscriptionFiltered], 10,8,1);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'reason' => $reason->value,
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(1, $json);
        $this->assertEquals($subscriptionFiltered->reason, $json[0]['reason']);
    }

    #[Test]
    public function it_filters_subscriptions_by_multiple_subscription_reason_list()
    {
        $reason1 = SubscriptionReasons::COURSE_ENROLLMENT->value;
        $reason2 = SubscriptionReasons::ADMIN_GLOBAL->value;
        $subscription1 = Subscription::factory()->create(['reason' => $reason1]);
        $subscription2 = Subscription::factory()->create(['reason' => $reason2]);

        $paginated = new LengthAwarePaginator([$subscription1, $subscription2], 10,8,1);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptions')
            ->once()
            ->andReturn($paginated);

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'reason' => [$reason1, $reason2],
        ]);
        $result = $service->list($dto);

        $json = $result->items();
        $this->assertCount(2, $json);
        $this->assertEquals($subscription1->reason, $json[0]['reason']);
        $this->assertEquals($subscription2->reason, $json[1]['reason']);
    }

    #[Test]
    public function it_fails_filters_subscriptions_by_subscription_reason_list()
    {
        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('list');

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'reason' => 'random'
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The reason must be a subscription reason or an array of subscription reasons.');
        $service->list($dto);
    }



    #[Test]
    public function it_returns_correct_data_types_for_subscription_find_by_id()
    {
        $subscription = Subscription::factory()->create();

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptionById')
            ->once()
            ->andReturn($subscription);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $result = $service->show($subscription->id);

        $this->assertEquals($subscription->id, $result->id);
        $this->assertEquals($subscription->subscriber->id, $result->subscriber->id);
        $this->assertEquals($subscription->publisher->id, $result->publisher->id);
        $this->assertEquals($subscription->reason, $result->reason);
        $this->assertEquals($subscription->created_at, $result->created_at);
        $this->assertEquals($subscription->updated_at, $result->updated_at);
    }

    #[Test]
    public function it_returns_404_for_non_existent_subscription_find_by_id()
    {
        $randomId = random_int(10000, 99999);

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptionById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_subscription_and_returns_correct_structure()
    {
        $subscriber = User::factory()->create();
        $publisher = User::factory()->create();
        $subscription = Subscription::factory()->create();

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('create')
            ->once()
            ->andReturn($subscription);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => $subscriber->id,
            'publisher_id' => $publisher->id,
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT->value,
        ]);
        $result = $service->create($dto);

        $this->assertEquals($subscription->id, $result->id);
        $this->assertEquals($subscription->subscriber->id, $result->subscriber->id);
        $this->assertEquals($subscription->publisher->id, $result->publisher->id);
        $this->assertEquals($subscription->reason, $result->reason);
        $this->assertEquals($subscription->created_at, $result->created_at);
        $this->assertEquals($subscription->updated_at, $result->updated_at);
    }

    #[Test]
    public function it_validates_subscriber_not_exists_create()
    {
        $user = $this->authenticatedUser();

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('create');

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => 99,
            'publisher_id' => User::factory()->create()->id,
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT->value,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->invalidFieldMessage('subscriber_id'));
        $service->create($dto);
    }

    #[Test]
    public function it_validates_publisher_not_exists_create()
    {
        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('create');

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => User::factory()->create()->id,
            'publisher_id' => 99,
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT->value,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->invalidFieldMessage('publisher_id'));
        $service->create($dto);
    }

    #[Test]
    public function it_validates_reason_not_valid_create()
    {
        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('create');

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => User::factory()->create()->id,
            'publisher_id' => User::factory()->create()->id,
            'reason' => 'random',
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->invalidFieldMessage('reason'));
        $service->create($dto);
    }

    #[Test]
    public function it_updates_subscription_and_returns_correct_structure()
    {
        $subscription = Subscription::factory()->create([
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT->value,
        ]);

        $subscription->reason = SubscriptionReasons::ADMIN_GLOBAL->value;
        $subscription->name = 'Node Update';

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('getSubscriptionById')
            ->once()
            ->andReturn($subscription);
        $subscriptionRepository->shouldNotReceive('update')
            ->once()
            ->andReturn($subscription);

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'reason' => SubscriptionReasons::ADMIN_GLOBAL->value,
        ]);
        $result = $service->update($dto, $subscription->id);

        $this->assertEquals($subscription->id, $result->id);
        $this->assertEquals(SubscriptionReasons::ADMIN_GLOBAL->value, $result->reason->value);
    }

    #[Test]
    public function it_validates_subscriber_not_exists_update()
    {
        $subscription = Subscription::factory()->create();

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('update');

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => 99
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->invalidFieldMessage('subscriber_id'));
        $service->update($dto, $subscription->id);
    }

    #[Test]
    public function it_validates_publisher_not_exists_update()
    {
        $subscription = Subscription::factory()->create();

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('update');

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'publisher_id' => 99
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage($this->invalidFieldMessage('publisher_id'));
        $service->update($dto, $subscription->id);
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

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldNotReceive('update');

        $this->app->instance(SubscriptionServiceInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $dto = SubscriptionServiceDTO::fromArray([
            'subscriber_id' => $subscriber->id,
            'publisher_id' => $publisher->id,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The subscriber id has already been taken. (and 1 more error)');
        $service->update($dto, $subscription->id);
    }

    #[Test]
    public function it_deletes_subscription_and_returns_204()
    {
        $subscription = Subscription::factory()->create();

        $subscriptionRepository = Mockery::mock(SubscriptionRepositoryInterface::class);
        $subscriptionRepository->shouldReceive('delete')->once();
        $subscriptionRepository->shouldReceive('getSubscriptionById')->once();

        $this->app->instance(SubscriptionRepositoryInterface::class, $subscriptionRepository);

        $service = new SubscriptionService($subscriptionRepository, new SubscriptionValidator());
        $service->delete($subscription->id);
    }
}
