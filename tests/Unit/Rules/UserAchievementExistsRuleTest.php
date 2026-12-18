<?php

namespace Tests\Unit\Rules;

use App\Models\Achievement;
use App\Models\User;
use App\Rules\UserAchievementExistsRule;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAchievementExistsRuleTest extends TestCase
{
    private function getErrors(mixed $userId, int $achievementId): array
    {
        $errors = [];
        (new UserAchievementExistsRule($achievementId))->validate('user_id', $userId, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_when_the_user_has_the_achievement()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($user->id);

        $this->assertEmpty($this->getErrors($user->id, $achievement->id));
    }

    #[Test]
    public function it_fails_when_the_user_does_not_have_the_achievement()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();

        $this->assertEquals(['The user does not have this achievement.'], $this->getErrors($user->id, $achievement->id));
    }

    #[Test]
    public function it_fails_when_the_user_has_a_different_achievement()
    {
        $achievement = Achievement::factory()->create();
        $other = Achievement::factory()->create();
        $user = User::factory()->create();
        $other->users()->attach($user->id);

        $this->assertNotEmpty($this->getErrors($user->id, $achievement->id));
    }

    #[Test]
    public function it_fails_when_another_user_has_the_achievement()
    {
        $achievement = Achievement::factory()->create();
        $owner = User::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($owner->id);

        $this->assertNotEmpty($this->getErrors($user->id, $achievement->id));
    }

    #[Test]
    public function it_fails_when_the_pivot_was_soft_deleted()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($user->id);
        DB::table('user_has_achievements')->update(['deleted_at' => now()]);

        $this->assertNotEmpty($this->getErrors($user->id, $achievement->id));
    }
}
