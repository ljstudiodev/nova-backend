<?php

namespace Repository;

use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\Enums\AchievementLevels;
use App\Enums\OrderDirection;
use App\Models\Achievement;
use App\Models\User;
use App\Repositories\Implementation\Achievement\AchievementRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementRepositoryTest extends TestCase
{
    private AchievementRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(AchievementRepository::class);
    }

    private function noFilters(): AchievementRepositoryDTO
    {
        return AchievementRepositoryDTO::fromArray([]);
    }

    #[Test]
    public function it_lists_all_achievements_when_no_filters_are_applied()
    {
        Achievement::factory()->count(3)->create();

        $result = $this->repository->getAchievements($this->noFilters());

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(3, $result->total());
    }

    #[Test]
    public function it_filters_by_name_using_partial_match()
    {
        Achievement::factory()->create(['name' => 'Curso Concluido Bronze']);
        Achievement::factory()->create(['name' => 'Outro Totalmente Diferente']);

        $dto = AchievementRepositoryDTO::fromArray(['name' => 'Concluido']);
        $result = $this->repository->getAchievements($dto);

        $this->assertEquals(1, $result->total());
    }

    #[Test]
    public function it_filters_by_family_key_using_partial_match()
    {
        // Regressão: o filtro de family_key não usava o operador `like`,
        // então nunca batia com nada de verdade.
        Achievement::factory()->create(['family_key' => 'onboarding-v2']);
        Achievement::factory()->create(['family_key' => 'retention']);

        $dto = AchievementRepositoryDTO::fromArray(['family_key' => 'onboarding']);
        $result = $this->repository->getAchievements($dto);

        $this->assertEquals(1, $result->total());
    }

    #[Test]
    public function it_filters_by_created_by_as_scalar()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        Achievement::factory()->create(['created_by' => $user1->id]);
        Achievement::factory()->create(['created_by' => $user2->id]);

        $dto = AchievementRepositoryDTO::fromArray(['created_by' => $user1->id]);
        $result = $this->repository->getAchievements($dto);

        $this->assertEquals(1, $result->total());
    }

    #[Test]
    public function it_filters_by_created_by_as_array()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $user3 = User::factory()->create();
        Achievement::factory()->create(['created_by' => $user1->id]);
        Achievement::factory()->create(['created_by' => $user2->id]);
        Achievement::factory()->create(['created_by' => $user3->id]);

        $dto = AchievementRepositoryDTO::fromArray(['created_by' => [$user1->id, $user2->id]]);
        $result = $this->repository->getAchievements($dto);

        $this->assertEquals(2, $result->total());
    }

    #[Test]
    public function it_filters_by_level_as_scalar_and_array()
    {
        Achievement::factory()->create(['level' => 'gold']);
        Achievement::factory()->create(['level' => 'silver']);
        Achievement::factory()->create(['level' => 'bronze']);

        $scalar = $this->repository->getAchievements(AchievementRepositoryDTO::fromArray(['level' => 'gold']));
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievements(AchievementRepositoryDTO::fromArray(['level' => ['gold', 'silver']]));
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_filters_by_icon_key_as_scalar_and_array()
    {
        Achievement::factory()->create(['icon_key' => 'trophy']);
        Achievement::factory()->create(['icon_key' => 'medal']);
        Achievement::factory()->create(['icon_key' => 'crown']);

        $scalar = $this->repository->getAchievements(AchievementRepositoryDTO::fromArray(['icon_key' => 'trophy']));
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievements(AchievementRepositoryDTO::fromArray(['icon_key' => ['trophy', 'medal']]));
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_filters_by_background_color_as_scalar_and_array()
    {
        Achievement::factory()->create(['background_color' => '#b91c1c']);
        Achievement::factory()->create(['background_color' => '#15803d']);
        Achievement::factory()->create(['background_color' => '#0369a1']);

        $scalar = $this->repository->getAchievements(AchievementRepositoryDTO::fromArray(['background_color' => '#b91c1c']));
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievements(AchievementRepositoryDTO::fromArray(['background_color' => ['#b91c1c', '#15803d']]));
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_filters_by_is_active()
    {
        Achievement::factory()->create(['is_active' => true]);
        Achievement::factory()->create(['is_active' => false]);

        $dto = AchievementRepositoryDTO::fromArray(['is_active' => true]);
        $result = $this->repository->getAchievements($dto);

        $this->assertEquals(1, $result->total());
    }

    #[Test]
    public function it_orders_by_the_given_column_and_direction()
    {
        Achievement::factory()->create(['name' => 'B Achievement']);
        Achievement::factory()->create(['name' => 'A Achievement']);
        Achievement::factory()->create(['name' => 'C Achievement']);

        $dto = AchievementRepositoryDTO::fromArray(['orderColumn' => 'name', 'orderDirection' => OrderDirection::ASC]);
        $result = $this->repository->getAchievements($dto);

        $this->assertEquals(['A Achievement', 'B Achievement', 'C Achievement'], $result->pluck('name')->all());
    }

    #[Test]
    public function it_defaults_ordering_to_id_ascending_when_not_specified()
    {
        $first = Achievement::factory()->create();
        $second = Achievement::factory()->create();

        $result = $this->repository->getAchievements($this->noFilters());

        $this->assertEquals([$first->id, $second->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_returns_all_results_when_perpage_is_all()
    {
        Achievement::factory()->count(15)->create();

        $dto = AchievementRepositoryDTO::fromArray(['perPage' => 'all']);
        $result = $this->repository->getAchievements($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(15, $result);
    }

    #[Test]
    public function it_paginates_with_the_given_perpage()
    {
        Achievement::factory()->count(15)->create();

        $dto = AchievementRepositoryDTO::fromArray(['perPage' => 5]);
        $result = $this->repository->getAchievements($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(5, $result->items());
        $this->assertEquals(15, $result->total());
    }

    #[Test]
    public function it_defaults_perpage_to_ten_when_not_specified()
    {
        Achievement::factory()->count(15)->create();

        $result = $this->repository->getAchievements($this->noFilters());

        $this->assertCount(10, $result->items());
    }

    #[Test]
    public function it_finds_an_achievement_by_id()
    {
        $achievement = Achievement::factory()->create();

        $result = $this->repository->getAchievementById($achievement->id);

        $this->assertTrue($achievement->is($result));
    }

    #[Test]
    public function it_throws_model_not_found_when_the_achievement_does_not_exist()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->getAchievementById(999999);
    }

    #[Test]
    public function it_creates_an_achievement()
    {
        $user = User::factory()->create();

        $dto = AchievementRepositoryDTO::fromArray([
            'name' => 'New Achievement',
            'created_by' => $user->id,
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
            'is_active' => true,
        ]);

        $result = $this->repository->create($dto);

        $this->assertInstanceOf(Achievement::class, $result);
        $this->assertDatabaseHas('achievements', [
            'id' => $result->id,
            'name' => 'New Achievement',
            'created_by' => $user->id,
            'level' => 'gold',
        ]);
    }

    #[Test]
    public function it_updates_only_the_provided_fields_and_keeps_the_rest()
    {
        $achievement = Achievement::factory()->create([
            'name' => 'Original Name',
            'description' => 'Original description',
            'level' => 'bronze',
        ]);

        $dto = AchievementRepositoryDTO::fromArray(['description' => 'Updated description']);
        $result = $this->repository->update($dto, $achievement);

        $this->assertEquals('Original Name', $result->name);
        $this->assertEquals(AchievementLevels::BRONZE, $result->level);
        $this->assertEquals('Updated description', $result->description);
        $this->assertDatabaseHas('achievements', [
            'id' => $achievement->id,
            'name' => 'Original Name',
            'description' => 'Updated description',
        ]);
    }

    #[Test]
    public function it_can_set_is_active_to_false_on_update()
    {
        $achievement = Achievement::factory()->create(['is_active' => true]);

        $dto = AchievementRepositoryDTO::fromArray(['is_active' => false]);
        $result = $this->repository->update($dto, $achievement);

        $this->assertFalse((bool) $result->is_active);
    }

    #[Test]
    public function it_deletes_an_achievement()
    {
        $achievement = Achievement::factory()->create();

        $this->repository->delete($achievement);

        $this->assertSoftDeleted('achievements', ['id' => $achievement->id]);
    }

    #[Test]
    public function it_updates_seen_at_when_the_pivot_already_exists()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($user->id);

        $this->repository->syncAchievementUsers(UserAchievementRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'achievement_id' => $achievement->id,
            'seen_at' => '2026-10-09 10:00:00',
        ]), $achievement);

        $this->assertDatabaseCount('user_has_achievements', 1);
        $this->assertDatabaseHas('user_has_achievements', [
            'user_id' => $user->id,
            'seen_at' => '2026-10-09 10:00:00',
        ]);
    }

    #[Test]
    public function it_returns_the_achievement_after_updating_seen_at()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($user->id);

        $result = $this->repository->syncAchievementUsers(UserAchievementRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'achievement_id' => $achievement->id,
            'seen_at' => '2026-10-09 10:00:00',
        ]), $achievement);

        $this->assertTrue($result->is($achievement));
    }

    #[Test]
    public function it_keeps_the_pivots_of_other_users_when_updating_seen_at()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $other = User::factory()->create();
        $achievement->users()->attach([$user->id, $other->id]);

        $this->repository->syncAchievementUsers(UserAchievementRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'achievement_id' => $achievement->id,
            'seen_at' => '2026-10-09 10:00:00',
        ]), $achievement);

        $this->assertDatabaseCount('user_has_achievements', 2);
        $this->assertDatabaseHas('user_has_achievements', ['user_id' => $other->id, 'seen_at' => null]);
    }

    #[Test]
    public function it_does_not_create_a_pivot_for_a_user_without_the_achievement()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();

        $this->repository->syncAchievementUsers(UserAchievementRepositoryDTO::fromArray([
            'user_id' => $user->id,
            'achievement_id' => $achievement->id,
            'seen_at' => '2026-10-09 10:00:00',
        ]), $achievement);

        $this->assertDatabaseCount('user_has_achievements', 0);
    }
}
