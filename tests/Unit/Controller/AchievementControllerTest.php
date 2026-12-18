<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Achievement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Services\Implementation\Achievement\AchievementService;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementControllerTest extends TestCase
{
    private array $headers = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    public static function allowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
        ];
    }

    public static function deniedRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
            'student'  => [RoleNames::STUDENT->value],
        ];
    }

    // ---- list ----------------------------------------------------------

    #[Test]
    public function it_lists_achievements()
    {
        $user = $this->authenticatedUser();
        $paginated = new LengthAwarePaginator([Achievement::factory()->make(['id' => 1])], 1, 10, 1);

        $achievementService = Mockery::mock(AchievementService::class);
        $achievementService->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(AchievementService::class, $achievementService);

        $response = $this->actingAs($user)->getJson('/api/achievements/list', $this->headers);

        $response->assertSuccessful();
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_allows_list_for_any_authenticated_role(string $role)
    {
        $user = $this->authenticatedUser($role);
        $paginated = new LengthAwarePaginator([Achievement::factory()->make(['id' => 1])], 1, 10, 1);

        $achievementService = Mockery::mock(AchievementService::class);
        $achievementService->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(AchievementService::class, $achievementService);

        $response = $this->actingAs($user)->getJson('/api/achievements/list', $this->headers);

        $response->assertSuccessful();
    }

    #[Test]
    public function it_requires_authentication_to_list()
    {
        $this->getJson('/api/achievements/list', ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    // ---- show ------------------------------------------------------------

    #[Test]
    public function it_shows_an_achievement()
    {
        $user = $this->authenticatedUser();
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($user)->getJson("/api/achievements/{$achievement->id}", $this->headers);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => $achievement->name]);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_allows_show_for_any_authenticated_role(string $role)
    {
        $user = $this->authenticatedUser($role);
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($user)->getJson("/api/achievements/{$achievement->id}", $this->headers);

        $response->assertSuccessful();
        $response->assertJsonFragment(['name' => $achievement->name]);
    }

    #[Test]
    public function it_requires_authentication_to_show()
    {
        $achievement = Achievement::factory()->create();

        $this->getJson("/api/achievements/{$achievement->id}", ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    // ---- create ------------------------------------------------------------

    #[Test]
    public function it_creates_an_achievement()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->postJson('/api/achievements/create', [
            'name' => 'First Achievement',
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
            'is_active' => true,
        ], $this->headers);

        $response->assertStatus(201);
        $this->assertDatabaseHas('achievements', [
            'name' => 'First Achievement',
            'created_by' => $user->id,
        ]);
    }

    #[Test]
    public function it_injects_created_by_from_the_authenticated_user()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->postJson('/api/achievements/create', [
            'name' => 'Second Achievement',
            'created_by' => 999999, // deve ser ignorado/sobrescrito
            'level' => 'silver',
            'icon_key' => 'medal',
            'background_color' => '#15803d',
            'is_active' => true,
        ], $this->headers);

        $response->assertStatus(201);
        $this->assertDatabaseHas('achievements', [
            'name' => 'Second Achievement',
            'created_by' => $user->id,
        ]);
    }

    #[Test]
    public function it_creates_a_non_platinum_achievement_with_a_white_background_color()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->postJson('/api/achievements/create', [
            'name' => 'White Background Achievement',
            'level' => 'bronze',
            'icon_key' => 'trophy',
            'background_color' => '#ffffff',
            'is_active' => true,
        ], $this->headers);

        $response->assertStatus(201);
        $this->assertDatabaseHas('achievements', [
            'name' => 'White Background Achievement',
            'background_color' => '#ffffff',
        ]);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_create_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);

        $response = $this->actingAs($user)->postJson('/api/achievements/create', [
            'name' => 'First Achievement',
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
        ], $this->headers);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('achievements', ['name' => 'First Achievement']);
    }

    #[Test]
    public function it_rejects_create_with_an_invalid_background_color()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->postJson('/api/achievements/create', [
            'name' => 'Invalid Color Achievement',
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#123456',
        ], $this->headers);

        $response->assertStatus(422);
    }

    // ---- update ------------------------------------------------------------

    #[Test]
    public function it_updates_an_achievement()
    {
        $user = $this->authenticatedUser();
        $achievement = Achievement::factory()->create(['description' => 'Old description']);

        $response = $this->actingAs($user)->patchJson("/api/achievements/{$achievement->id}", [
            'description' => 'New description',
        ], $this->headers);

        $response->assertSuccessful();
        $this->assertDatabaseHas('achievements', [
            'id' => $achievement->id,
            'description' => 'New description',
        ]);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_update_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($user)->patchJson("/api/achievements/{$achievement->id}", [
            'description' => 'New description',
        ], $this->headers);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_rejects_updating_a_nonexistent_achievement()
    {
        // O id inexistente agora é barrado pelo findOrFail() do repository
        // (ModelNotFoundException -> 404), não mais por uma regra de validação.
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->patchJson('/api/achievements/999999', [
            'description' => 'New description',
        ], $this->headers);

        $response->assertStatus(404);
    }

    // ---- delete ------------------------------------------------------------

    #[Test]
    public function it_deletes_an_achievement()
    {
        $user = $this->authenticatedUser();
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($user)->deleteJson("/api/achievements/{$achievement->id}", [], $this->headers);

        $response->assertStatus(204);
        $this->assertSoftDeleted('achievements', ['id' => $achievement->id]);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_delete_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($user)->deleteJson("/api/achievements/{$achievement->id}", [], $this->headers);

        $response->assertStatus(403);
        $this->assertDatabaseHas('achievements', ['id' => $achievement->id, 'deleted_at' => null]);
    }

    #[Test]
    public function it_rejects_deleting_a_nonexistent_achievement()
    {
        // Mesmo caso do update: findOrFail() no repository -> ModelNotFoundException -> 404.
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->deleteJson('/api/achievements/999999', [], $this->headers);

        $response->assertStatus(404);
    }

    // ---- updateSeenAt ------------------------------------------------------

    public static function seenAtAllowedRoles(): array
    {
        return [
            'developer' => [RoleNames::DEVELOPER->value],
            'admin'     => [RoleNames::ADMIN->value],
            'student'   => [RoleNames::STUDENT->value],
        ];
    }

    public static function seenAtDeniedRoles(): array
    {
        return [
            'trainer'  => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager'  => [RoleNames::MANAGER->value],
        ];
    }

    #[Test]
    #[DataProvider('seenAtAllowedRoles')]
    public function it_marks_the_achievement_as_seen_for_the_authenticated_user(string $role)
    {
        $user = $this->authenticatedUser($role);
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach($user->id);

        $response = $this->actingAs($user)->putJson("/api/achievements/{$achievement->id}/seen-at", [], $this->headers);

        $response->assertSuccessful();
        $response->assertJsonPath('data.id', $achievement->id);
        $this->assertNotNull(
            DB::table('user_has_achievements')->where('user_id', $user->id)->where('achievement_id', $achievement->id)->value('seen_at')
        );
    }

    #[Test]
    public function it_ignores_user_id_and_seen_at_sent_by_the_client()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $other = User::factory()->create();
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach([$user->id, $other->id]);

        $response = $this->actingAs($user)->putJson("/api/achievements/{$achievement->id}/seen-at", [
            'user_id' => $other->id,
            'seen_at' => '2000-01-01 00:00:00',
        ], $this->headers);

        $response->assertSuccessful();
        $this->assertNull(DB::table('user_has_achievements')->where('user_id', $other->id)->value('seen_at'));
        $seenAt = DB::table('user_has_achievements')->where('user_id', $user->id)->value('seen_at');
        $this->assertNotNull($seenAt);
        $this->assertNotEquals('2000-01-01 00:00:00', $seenAt);
    }

    #[Test]
    public function it_does_not_change_the_seen_at_of_other_users()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $other = User::factory()->create();
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach([$user->id, $other->id]);

        $this->actingAs($user)->putJson("/api/achievements/{$achievement->id}/seen-at", [], $this->headers)->assertSuccessful();

        $this->assertDatabaseCount('user_has_achievements', 2);
        $this->assertDatabaseHas('user_has_achievements', ['user_id' => $other->id, 'seen_at' => null]);
    }

    #[Test]
    public function it_returns_422_when_the_user_does_not_have_the_achievement()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($user)->putJson("/api/achievements/{$achievement->id}/seen-at", [], $this->headers);

        $response->assertStatus(422);
        $this->assertDatabaseCount('user_has_achievements', 0);
    }

    #[Test]
    public function it_returns_404_when_marking_seen_a_nonexistent_achievement()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);

        $response = $this->actingAs($user)->putJson('/api/achievements/999999/seen-at', [], $this->headers);

        $response->assertStatus(404);
    }

    #[Test]
    #[DataProvider('seenAtDeniedRoles')]
    public function it_denies_marking_seen_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $achievement = Achievement::factory()->create();
        $achievement->users()->attach($user->id);

        $response = $this->actingAs($user)->putJson("/api/achievements/{$achievement->id}/seen-at", [], $this->headers);

        $response->assertStatus(403);
        $this->assertNull(DB::table('user_has_achievements')->where('user_id', $user->id)->value('seen_at'));
    }
}
