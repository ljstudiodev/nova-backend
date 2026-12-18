<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\Achievement\AchievementUpdateSeentAtRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementUpdateSeentAtRequestTest extends TestCase
{
    public static function allowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'student'   => [RoleNames::STUDENT->value],
        ];
    }

    public static function deniedRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    private function requestFor(string $role): AchievementUpdateSeentAtRequest
    {
        $user = $this->authenticatedUser($role);
        $request = new AchievementUpdateSeentAtRequest();
        $request->setUserResolver(fn () => $user);

        return $request;
    }

    #[Test]
    #[DataProvider('allowedRoles')]
    public function it_authorizes_student_admin_and_developer(string $role)
    {
        $this->assertTrue($this->requestFor($role)->authorize());
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_does_not_authorize_trainer_director_and_manager(string $role)
    {
        $this->assertFalse($this->requestFor($role)->authorize());
    }

    #[Test]
    public function it_accepts_a_valid_user_id_and_seen_at()
    {
        $user = User::factory()->create();

        $validator = Validator::make(
            ['user_id' => $user->id, 'seen_at' => '2026-10-09 10:00:00'],
            (new AchievementUpdateSeentAtRequest())->rules()
        );

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_a_nonexistent_user_id()
    {
        $validator = Validator::make(
            ['user_id' => 999999, 'seen_at' => '2026-10-09 10:00:00'],
            (new AchievementUpdateSeentAtRequest())->rules()
        );

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_a_missing_user_id_or_seen_at()
    {
        $rules = (new AchievementUpdateSeentAtRequest())->rules();

        $this->assertTrue(Validator::make(['seen_at' => '2026-10-09 10:00:00'], $rules)->fails());
        $this->assertTrue(Validator::make(['user_id' => User::factory()->create()->id], $rules)->fails());
    }

    #[Test]
    public function it_rejects_an_invalid_seen_at()
    {
        $validator = Validator::make(
            ['user_id' => User::factory()->create()->id, 'seen_at' => 'not-a-date'],
            (new AchievementUpdateSeentAtRequest())->rules()
        );

        $this->assertTrue($validator->fails());
    }
}
