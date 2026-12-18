<?php

namespace Repository;

use App\DTO\Repository\SubscriptionRepositoryDTO;
use App\Enums\OrderDirection;
use App\Enums\SubscriptionReasons;
use App\Models\Entity;
use App\Models\Subscription;
use App\Models\User;
use App\Repositories\Implementation\SubscriptionRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SubscriptionRepositoryTest extends TestCase
{
    private SubscriptionRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(SubscriptionRepository::class);
    }

    #[Test]
    public function it_creates_subscription()
    {
        $subscriber = User::factory()->create();
        $publisher = User::factory()->create();
        $dto = SubscriptionRepositoryDTO::fromArray([
            'subscriber_id' => $subscriber->id,
            'publisher_id' => $publisher->id,
            'reason' => SubscriptionReasons::ADMIN_GLOBAL->value,
        ]);

        $subscription = $this->repository->create($dto);

        $this->assertInstanceOf(Subscription::class, $subscription);
        $this->assertEquals($dto->publisher_id, $subscription->publisher->id);
        $this->assertEquals($dto->subscriber_id, $subscription->subscriber->id);
        $this->assertDatabaseHas('subscriptions', ['reason' => $dto->reason]);
    }

    #[Test]
    public function it_gets_subscriptions_by_one_subscriber_id()
    {
        $subscriber = User::factory()->create();
        Subscription::factory()->create(['subscriber_id' => $subscriber->id]);
        Subscription::factory()->create();
        Subscription::factory()->create();

        $dto = SubscriptionRepositoryDTO::fromArray([
            'subscriber_id' => $subscriber->id,
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(1, $subscriptions->total());
        $this->assertCount(1, $subscriptions->items());
        $this->assertEquals($subscriber->id, $subscriptions->first()->subscriber->id);
    }

    #[Test]
    public function it_gets_subscriptions_by_multiple_user_id()
    {
        $subscriber1 = User::factory()->create();
        $subscriber2 = User::factory()->create();
        Subscription::factory()->create(['subscriber_id' => $subscriber1->id]);
        Subscription::factory()->create(['subscriber_id' => $subscriber2->id]);
        Subscription::factory()->create();

        $dto = SubscriptionRepositoryDTO::fromArray([
            'subscriber_id' => [$subscriber1->id, $subscriber2->id],
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(2, $subscriptions->total());
        $this->assertCount(2, $subscriptions->items());
        $this->assertEquals($subscriber1->id, $subscriptions->first()->subscriber->id);
        $this->assertEquals($subscriber2->id, $subscriptions->last()->subscriber->id);
    }


    #[Test]
    public function it_gets_subscriptions_by_one_publisher_id()
    {
        $publisher = User::factory()->create();
        Subscription::factory()->create(['publisher_id' => $publisher->id]);
        Subscription::factory()->create();
        Subscription::factory()->create();

        $dto = SubscriptionRepositoryDTO::fromArray([
            'publisher_id' => $publisher->id,
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(1, $subscriptions->total());
        $this->assertCount(1, $subscriptions->items());
        $this->assertEquals($publisher->id, $subscriptions->first()->publisher->id);
    }

    #[Test]
    public function it_gets_subscriptions_by_multiple_publisher_id()
    {
        $publisher1 = User::factory()->create();
        $publisher2 = User::factory()->create();

        Subscription::factory()->create(['publisher_id' => $publisher1->id]);
        Subscription::factory()->create(['publisher_id' => $publisher2->id]);
        Subscription::factory()->create();

        $dto = SubscriptionRepositoryDTO::fromArray([
            'publisher_id' => [$publisher1->id, $publisher2->id],
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(2, $subscriptions->total());
        $this->assertCount(2, $subscriptions->items());
        $this->assertEquals($publisher1->id, $subscriptions->first()->publisher->id);
        $this->assertEquals($publisher2->id, $subscriptions->last()->publisher->id);
    }

    #[Test]
    public function it_gets_subscriptions_by_one_reason()
    {
        Subscription::factory()->create(['reason' => SubscriptionReasons::COURSE_ENROLLMENT->value]);
        Subscription::factory()->create(['reason' => SubscriptionReasons::ADMIN_GLOBAL->value]);
        Subscription::factory()->create(['reason' => SubscriptionReasons::INSTANCE_ADMIN->value]);

        $dto = SubscriptionRepositoryDTO::fromArray([
            'reason' => SubscriptionReasons::COURSE_ENROLLMENT->value
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(1, $subscriptions->total());
        $this->assertCount(1, $subscriptions->items());
        $this->assertEquals(SubscriptionReasons::COURSE_ENROLLMENT->value, $subscriptions->first()->reason->value);
    }

    #[Test]
    public function it_gets_subscriptions_by_multiple_reason()
    {
        Subscription::factory()->create(['reason' => SubscriptionReasons::COURSE_ENROLLMENT->value]);
        Subscription::factory()->create(['reason' => SubscriptionReasons::ADMIN_GLOBAL->value]);
        Subscription::factory()->create(['reason' => SubscriptionReasons::INSTANCE_ADMIN->value]);

        $dto = SubscriptionRepositoryDTO::fromArray([
            'reason' => [SubscriptionReasons::COURSE_ENROLLMENT->value, SubscriptionReasons::ADMIN_GLOBAL->value],
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(2, $subscriptions->total());
        $this->assertCount(2, $subscriptions->items());
        $this->assertEquals(SubscriptionReasons::COURSE_ENROLLMENT->value, $subscriptions->first()->reason->value);
        $this->assertEquals(SubscriptionReasons::ADMIN_GLOBAL->value, $subscriptions->last()->reason->value);
    }

    #[Test]
    public function it_gets_subscriptions_by_created_by()
    {
        Subscription::factory()->create(['created_at' => '2026-01-01']);
        $subscription1 = Subscription::factory()->create(['created_at' => '2026-01-03']);
        $subscription2 = Subscription::factory()->create(['created_at' => '2026-01-05']);

        $dto = SubscriptionRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(2, $subscriptions->total());
        $this->assertCount(2, $subscriptions->items());
        $this->assertEquals($subscription1->id, $subscriptions->first()->id);
        $this->assertEquals($subscription2->id, $subscriptions->last()->id);

    }

    #[Test]
    public function it_gets_subscriptions_by_updated_at()
    {
        Subscription::factory()->create(['updated_at' => '2026-01-01']);
        $subscription1 = Subscription::factory()->create(['updated_at' => '2026-01-03']);
        $subscription2 = Subscription::factory()->create(['updated_at' => '2026-01-05']);

        $dto = SubscriptionRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(2, $subscriptions->total());
        $this->assertCount(2, $subscriptions->items());
        $this->assertEquals($subscription1->id, $subscriptions->first()->id);
        $this->assertEquals($subscription2->id, $subscriptions->last()->id);
    }

    #[Test]
    public function it_gets_all_subscriptions_when_no_filter_with_paginate_set()
    {
        Subscription::factory()->count(10)->create();

        $dto = SubscriptionRepositoryDTO::fromArray(['perPage' => 5]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(10, $subscriptions->total());
        $this->assertCount(5, $subscriptions->items());
    }

    #[Test]
    public function it_gets_all_subscriptions_when_no_filter_with_no_paginate_set()
    {
        Subscription::factory()->count(15)->create();

        $dto = SubscriptionRepositoryDTO::fromArray([]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(15, $subscriptions->total());
        $this->assertCount(10, $subscriptions->items());
    }

    #[Test]
    public function it_gets_all_subscriptions_when_perpage_is_all()
    {
        Subscription::factory()->count(12)->create();

        $dto = SubscriptionRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getSubscriptions($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_subscriptions_when_no_filter_with_order_column_and_order_direction_set()
    {
        $subscription1 = Subscription::factory()->create(['publisher_id' => 100]);
        $subscription2 = Subscription::factory()->create(['publisher_id' => 102]);
        $subscription3 = Subscription::factory()->create(['publisher_id' => 101]);

        $dto = SubscriptionRepositoryDTO::fromArray([
            'orderColumn' => 'publisher_id',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $subscriptions = $this->repository->getSubscriptions($dto);

        $this->assertEquals(3, $subscriptions->total());
        $this->assertCount(3, $subscriptions->items());
        $this->assertEquals($subscription2->publisher_id, $subscriptions[0]->publisher_id);
        $this->assertEquals($subscription3->publisher_id, $subscriptions[1]->publisher_id);
        $this->assertEquals($subscription1->publisher_id, $subscriptions[2]->publisher_id);
    }

    #[Test]
    public function it_gets_subscription_by_id()
    {
        $subscription = Subscription::factory()->create();

        $foundPreference = $this->repository->getSubscriptionById($subscription->id);

        $this->assertNotNull($foundPreference);
        $this->assertEquals($subscription->id, $foundPreference->id);
    }

    #[Test]
    public function it_updates_subscription()
    {
        $oldSubscriber = User::factory()->create();
        $newSubscriber = User::factory()->create();
        $oldPublisher = User::factory()->create();
        $newPublisher = Entity::factory()->create();
        $oldSubscription = Subscription::factory()->create([
            'publisher_id' => $oldPublisher->id,
            'subscriber_id' => $oldSubscriber->id,
        ]);

        $dto = SubscriptionRepositoryDTO::fromArray([
            'publisher_id' => $newPublisher->id,
            'subscriber_id' => $newSubscriber->id,
        ]);

        $updatedSubscription = $this->repository->update($dto, $oldSubscription);

        $this->assertInstanceOf(Subscription::class, $updatedSubscription);
        $this->assertEquals($dto->publisher_id, $updatedSubscription->publisher->id);
        $this->assertEquals($dto->subscriber_id, $updatedSubscription->subscriber->id);
        $this->assertDatabaseHas('subscriptions', ['subscriber_id' => $dto->subscriber_id]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldPublisher = User::factory()->create();
        $newPublisher = User::factory()->create();

        $subscription = Subscription::factory()->create([
            'subscriber_id' => User::factory()->create(),
            'publisher_id' => $oldPublisher,
        ]);

        $dto = SubscriptionRepositoryDTO::fromArray([
            'publisher_id' => $newPublisher->id,
        ]);

        $updatedSubscription = $this->repository->update($dto, $subscription);

        $this->assertInstanceOf(Subscription::class, $updatedSubscription);
        $this->assertEquals($dto->publisher_id, $updatedSubscription->publisher->id);
        $this->assertDatabaseHas('subscriptions', ['publisher_id' => $dto->publisher_id]);
    }

    #[Test]
    public function it_deletes_subscription()
    {
        $subscription = Subscription::factory()->create();

        $this->repository->delete($subscription);

        $this->assertDatabaseMissing('subscriptions', ['id' => $subscription->id]);
    }
}
