<?php

namespace Tests\Unit\Enums;

use App\Enums\RoleNames;
use App\Enums\SubscriptionReasons;
use App\Models\Subscription;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class SubscriptionReasonsTest extends TestCase
{
    #[Test]
    public function to_array_contains_every_case_exactly_once()
    {
        $expected = array_map(fn ($case) => $case->value, SubscriptionReasons::cases());

        $this->assertEqualsCanonicalizing($expected, SubscriptionReasons::toArray());
        $this->assertCount(count(SubscriptionReasons::cases()), array_unique(SubscriptionReasons::toArray()));
    }

    #[Test]
    public function it_has_user_follow_reason()
    {
        $this->assertSame('user_follow', SubscriptionReasons::USER_FOLLOW->value);
        $this->assertContains('user_follow', SubscriptionReasons::toArray());
    }

    #[Test]
    public function it_persists_a_subscription_with_user_follow_reason()
    {
        $subscription = Subscription::factory()->create([
            'reason' => SubscriptionReasons::USER_FOLLOW->value,
        ]);

        $this->assertDatabaseHas('subscriptions', [
            'id' => $subscription->id,
            'reason' => 'user_follow',
        ]);
    }

    #[Test]
    public function every_role_creates_and_removes_own_user_follow_subscription()
    {
        $roles = [
            RoleNames::STUDENT->value,
            RoleNames::DIRECTOR->value,
            RoleNames::MANAGER->value,
            RoleNames::TRAINER->value,
        ];

        foreach ($roles as $role) {
            $user = $this->authenticatedUser($role);
            $publisher = User::factory()->create();

            $response = $this->actingAs($user)->postJson('/api/subscriptions/create', [
                'subscriber_id' => $user->id,
                'publisher_id' => $publisher->id,
                'reason' => SubscriptionReasons::USER_FOLLOW->value,
            ], [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ]);

            $response->assertSuccessful();
            $json = $response->json()['data'];
            $this->assertSame('user_follow', $json['reason']);
            $this->assertSame($user->id, $json['subscriber']['id']);

            $this->actingAs($user)->deleteJson("/api/subscriptions/{$json['id']}", [], [
                'Accept' => 'application/json',
                'Authorization' => 'Bearer fake_jwt',
            ])->assertNoContent();

            $this->assertDatabaseMissing('subscriptions', ['id' => $json['id']]);
        }
    }
}
