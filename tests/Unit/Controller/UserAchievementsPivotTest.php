<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAchievementsPivotTest extends TestCase
{
    private const HEADERS = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];

    private function achievementsOf(User $viewer, User $target): array
    {
        $response = $this->actingAs($viewer)->getJson("/api/users/{$target->id}", self::HEADERS);
        $response->assertOk();

        return array_column($response->json('data.achievements'), null, 'id');
    }

    #[Test]
    public function an_unseen_achievement_comes_with_a_null_seen_at_and_the_earned_at(): void
    {
        $viewer = $this->authenticatedUser();
        $target = User::factory()->create();
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach($target->id);

        $item = $this->achievementsOf($viewer, $target)[$achievement->id];

        $this->assertArrayHasKey('seen_at', $item);
        $this->assertNull($item['seen_at']);
        $this->assertNotNull($item['earned_at']);
    }

    #[Test]
    public function earned_at_is_the_date_the_user_got_the_achievement(): void
    {
        $viewer = $this->authenticatedUser();
        $target = User::factory()->create();
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach($target->id);
        DB::table('user_has_achievements')
            ->where('user_id', $target->id)
            ->update(['created_at' => '2026-03-10 08:30:00']);

        $item = $this->achievementsOf($viewer, $target)[$achievement->id];

        $this->assertStringStartsWith('2026-03-10', $item['earned_at']);
    }

    #[Test]
    public function seen_at_is_filled_after_the_user_marks_the_achievement_as_seen(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach($student->id);

        $this->assertNull($this->achievementsOf($student, $student)[$achievement->id]['seen_at']);

        $this->actingAs($student)
            ->putJson("/api/achievements/{$achievement->id}/seen-at", [], self::HEADERS)
            ->assertSuccessful();

        $this->assertNotNull($this->achievementsOf($student, $student)[$achievement->id]['seen_at']);
    }

    #[Test]
    public function marking_one_achievement_as_seen_does_not_touch_the_others_of_the_user(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $seen = Achievement::factory()->create();
        $unseen = Achievement::factory()->create();
        $student->achievements()->attach([$seen->id, $unseen->id]);

        $this->actingAs($student)
            ->putJson("/api/achievements/{$seen->id}/seen-at", [], self::HEADERS)
            ->assertSuccessful();

        $items = $this->achievementsOf($student, $student);
        $this->assertNotNull($items[$seen->id]['seen_at']);
        $this->assertNull($items[$unseen->id]['seen_at']);
    }

    #[Test]
    public function a_user_only_receives_his_own_achievements_and_seen_state(): void
    {
        $viewer = $this->authenticatedUser();
        $mine = User::factory()->create();
        $other = User::factory()->create();
        $shared = Achievement::factory()->create();
        $onlyOther = Achievement::factory()->create();
        $shared->users()->attach([$mine->id, $other->id]);
        $onlyOther->users()->attach($other->id);
        DB::table('user_has_achievements')
            ->where('user_id', $other->id)
            ->update(['seen_at' => '2026-03-10 08:30:00']);

        $items = $this->achievementsOf($viewer, $mine);

        $this->assertSame([$shared->id], array_keys($items));
        $this->assertNull($items[$shared->id]['seen_at']);
    }

    #[Test]
    public function the_achievement_crud_does_not_expose_the_pivot_fields(): void
    {
        $user = $this->authenticatedUser();
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach($user->id);

        $show = $this->actingAs($user)->getJson("/api/achievements/{$achievement->id}", self::HEADERS);
        $list = $this->actingAs($user)->getJson('/api/achievements/list', self::HEADERS);

        $show->assertOk();
        $this->assertArrayNotHasKey('seen_at', $show->json('data'));
        $this->assertArrayNotHasKey('earned_at', $show->json('data'));
        $list->assertOk();
        $this->assertArrayNotHasKey('seen_at', $list->json('data.0'));
        $this->assertArrayNotHasKey('earned_at', $list->json('data.0'));
    }

    #[Test]
    public function the_seen_response_does_not_expose_the_pivot_fields(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach($student->id);

        $response = $this->actingAs($student)
            ->putJson("/api/achievements/{$achievement->id}/seen-at", [], self::HEADERS);

        $response->assertSuccessful();
        $this->assertArrayNotHasKey('seen_at', $response->json('data'));
    }
}
