<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Services\Implementation\Achievement\AchievementCriteriaService;
use Illuminate\Pagination\LengthAwarePaginator;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaControllerTest extends TestCase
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
    public function it_lists_achievement_criteria()
    {
        $user = $this->authenticatedUser();
        $paginated = new LengthAwarePaginator([AchievementCriteria::factory()->make(['id' => 1])], 1, 10, 1);

        $service = Mockery::mock(AchievementCriteriaService::class);
        $service->shouldReceive('list')->once()->andReturn($paginated);
        $this->app->instance(AchievementCriteriaService::class, $service);

        $response = $this->actingAs($user)->getJson('/api/achievements-criteria/list', $this->headers);

        $response->assertSuccessful();
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_list_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);

        $service = Mockery::mock(AchievementCriteriaService::class);
        $service->shouldNotReceive('list');
        $this->app->instance(AchievementCriteriaService::class, $service);

        $response = $this->actingAs($user)->getJson('/api/achievements-criteria/list', $this->headers);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_requires_authentication_to_list()
    {
        $this->getJson('/api/achievements-criteria/list', ['Accept' => 'application/json'])
            ->assertStatus(401);
    }

    // ---- show ------------------------------------------------------------

    #[Test]
    public function it_shows_an_achievement_criteria()
    {
        $user = $this->authenticatedUser();
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create(['achievement_id' => $achievement->id]);

        $response = $this->actingAs($user)->getJson("/api/achievements-criteria/{$criteria->id}", $this->headers);

        $response->assertSuccessful();
        $response->assertJsonFragment(['target_value' => $criteria->target_value]);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_show_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $criteria = AchievementCriteria::factory()->create();

        $response = $this->actingAs($user)->getJson("/api/achievements-criteria/{$criteria->id}", $this->headers);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_returns_404_for_a_nonexistent_criteria_on_show()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->getJson('/api/achievements-criteria/999999', $this->headers);

        $response->assertStatus(404);
    }

    // ---- create ------------------------------------------------------------

    #[Test]
    public function it_creates_an_achievement_criteria()
    {
        $user = $this->authenticatedUser();
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/achievements-criteria/create', [
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ], $this->headers);

        $response->assertStatus(201);
        $this->assertDatabaseHas('achievement_criteria', [
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_create_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $achievement = Achievement::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/achievements-criteria/create', [
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ], $this->headers);

        $response->assertStatus(403);
        $this->assertDatabaseMissing('achievement_criteria', ['achievement_id' => $achievement->id]);
    }

    #[Test]
    public function it_rejects_create_with_a_nonexistent_achievement_id()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->postJson('/api/achievements-criteria/create', [
            'achievement_id' => 999999,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ], $this->headers);

        $response->assertStatus(422);
    }

    #[Test]
    public function it_rejects_create_with_more_than_one_relation_field_filled()
    {
        $user = $this->authenticatedUser();
        $achievement = Achievement::factory()->create();
        $course = \App\Models\Course::factory()->create();
        $trail = \App\Models\Trail::factory()->create();

        $response = $this->actingAs($user)->postJson('/api/achievements-criteria/create', [
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
            'course_id' => $course->id,
            'trail_id' => $trail->id,
        ], $this->headers);

        $response->assertStatus(422);
    }

    // ---- update ------------------------------------------------------------

    #[Test]
    public function it_updates_an_achievement_criteria()
    {
        $user = $this->authenticatedUser();
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'target_value' => 10,
        ]);

        $response = $this->actingAs($user)->patchJson("/api/achievements-criteria/{$criteria->id}", [
            'target_value' => 20,
        ], $this->headers);

        $response->assertSuccessful();
        $this->assertDatabaseHas('achievement_criteria', [
            'id' => $criteria->id,
            'target_value' => 20,
        ]);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_update_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $criteria = AchievementCriteria::factory()->create();

        $response = $this->actingAs($user)->patchJson("/api/achievements-criteria/{$criteria->id}", [
            'target_value' => 20,
        ], $this->headers);

        $response->assertStatus(403);
    }

    #[Test]
    public function it_rejects_updating_a_nonexistent_achievement_criteria()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->patchJson('/api/achievements-criteria/999999', [
            'target_value' => 20,
        ], $this->headers);

        $response->assertStatus(404);
    }

    // ---- delete ------------------------------------------------------------

    #[Test]
    public function it_deletes_an_achievement_criteria()
    {
        $user = $this->authenticatedUser();
        $criteria = AchievementCriteria::factory()->create();

        $response = $this->actingAs($user)->deleteJson("/api/achievements-criteria/{$criteria->id}", [], $this->headers);

        $response->assertStatus(204);
        $this->assertSoftDeleted('achievement_criteria', ['id' => $criteria->id]);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function it_denies_delete_for_unauthorized_roles(string $role)
    {
        $user = $this->authenticatedUser($role);
        $criteria = AchievementCriteria::factory()->create();

        $response = $this->actingAs($user)->deleteJson("/api/achievements-criteria/{$criteria->id}", [], $this->headers);

        $response->assertStatus(403);
        $this->assertDatabaseHas('achievement_criteria', ['id' => $criteria->id, 'deleted_at' => null]);
    }

    #[Test]
    public function it_rejects_deleting_a_nonexistent_achievement_criteria()
    {
        $user = $this->authenticatedUser();

        $response = $this->actingAs($user)->deleteJson('/api/achievements-criteria/999999', [], $this->headers);

        $response->assertStatus(404);
    }
}
