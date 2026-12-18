<?php

namespace Service;

use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Service\Achievement\AchievementServiceDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\Models\Achievement;
use App\Models\User;
use App\Repositories\Contracts\Achievement\AchievementRepositoryInterface;
use App\Services\Implementation\Achievement\AchievementService;
use App\Validators\Achievement\AchievementValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementServiceTest extends TestCase
{
    private function makeService(AchievementRepositoryInterface $repository): AchievementService
    {
        return new AchievementService($repository, new AchievementValidator());
    }

    #[Test]
    public function it_lists_achievements_from_repository()
    {
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievements')
            ->once()
            ->with(Mockery::type(AchievementRepositoryDTO::class))
            ->andReturn($paginated);

        $service = $this->makeService($repository);
        $result = $service->list(AchievementServiceDTO::fromArray([]));

        $this->assertSame($paginated, $result);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_list_filters_before_calling_repository()
    {
        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldNotReceive('getAchievements');

        $service = $this->makeService($repository);

        $this->expectException(ValidationException::class);
        $service->list(AchievementServiceDTO::fromArray(['level' => 'not-a-level']));
    }

    #[Test]
    public function it_shows_an_achievement_by_id()
    {
        $achievement = Achievement::factory()->create();

        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')
            ->once()
            ->with($achievement->id)
            ->andReturn($achievement);

        $service = $this->makeService($repository);
        $result = $service->show($achievement->id);

        $this->assertSame($achievement, $result);
    }

    #[Test]
    public function it_throws_model_not_found_when_showing_a_nonexistent_id()
    {
        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')
            ->once()
            ->with(999999)
            ->andThrow(new ModelNotFoundException());

        $service = $this->makeService($repository);

        $this->expectException(ModelNotFoundException::class);
        $service->show(999999);
    }

    #[Test]
    public function it_creates_an_achievement()
    {
        $achievement = Achievement::factory()->make();

        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::type(AchievementRepositoryDTO::class))
            ->andReturn($achievement);

        $service = $this->makeService($repository);
        $result = $service->create(AchievementServiceDTO::fromArray([
            'name' => 'First Achievement',
            'created_by' => 1,
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
            'is_active' => true,
        ]));

        $this->assertSame($achievement, $result);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_create_payload_before_calling_repository()
    {
        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        $service = $this->makeService($repository);

        $this->expectException(ValidationException::class);
        $service->create(AchievementServiceDTO::fromArray([]));
    }

    #[Test]
    public function it_updates_an_achievement()
    {
        $achievement = Achievement::factory()->create();
        $updated = Achievement::factory()->make(['description' => 'Updated']);

        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')
            ->once()
            ->with($achievement->id)
            ->andReturn($achievement);
        $repository->shouldReceive('update')
            ->once()
            ->with(Mockery::type(AchievementRepositoryDTO::class), $achievement)
            ->andReturn($updated);

        $service = $this->makeService($repository);
        $result = $service->update(AchievementServiceDTO::fromArray(['description' => 'Updated']), $achievement->id);

        $this->assertSame($updated, $result);
    }

    #[Test]
    public function it_throws_model_not_found_when_updating_a_nonexistent_id()
    {
        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')
            ->once()
            ->with(999999)
            ->andThrow(new ModelNotFoundException());
        $repository->shouldNotReceive('update');

        $service = $this->makeService($repository);

        $this->expectException(ModelNotFoundException::class);
        $service->update(AchievementServiceDTO::fromArray(['description' => 'Updated']), 999999);
    }

    #[Test]
    public function it_deletes_an_achievement()
    {
        $achievement = Achievement::factory()->create();

        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')
            ->once()
            ->with($achievement->id)
            ->andReturn($achievement);
        $repository->shouldReceive('delete')
            ->once()
            ->with($achievement);

        $service = $this->makeService($repository);
        $service->delete($achievement->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_throws_model_not_found_when_deleting_a_nonexistent_id()
    {
        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')
            ->once()
            ->with(999999)
            ->andThrow(new ModelNotFoundException());
        $repository->shouldNotReceive('delete');

        $service = $this->makeService($repository);

        $this->expectException(ModelNotFoundException::class);
        $service->delete(999999);
    }

    // ---- updateSeenAt ------------------------------------------------------

    #[Test]
    public function it_syncs_the_seen_at_of_the_user_achievement()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();
        $achievement->users()->attach($user->id);

        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')->once()->with($achievement->id)->andReturn($achievement);
        $repository->shouldReceive('syncAchievementUsers')
            ->once()
            ->with(Mockery::on(fn ($dto) => $dto instanceof UserAchievementRepositoryDTO
                && $dto->user_id === $user->id
                && $dto->achievement_id === $achievement->id
                && $dto->seen_at === '2026-10-09 10:00:00'), $achievement)
            ->andReturn($achievement);

        $result = $this->makeService($repository)->updateSeenAt(
            AchievementServiceDTO::fromArray(['user_id' => $user->id, 'seen_at' => '2026-10-09 10:00:00']),
            $achievement->id
        );

        $this->assertSame($achievement, $result);
    }

    #[Test]
    public function it_throws_model_not_found_when_marking_seen_a_nonexistent_achievement()
    {
        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')->once()->with(999999)->andThrow(new ModelNotFoundException());
        $repository->shouldNotReceive('syncAchievementUsers');

        $this->expectException(ModelNotFoundException::class);

        $this->makeService($repository)->updateSeenAt(
            AchievementServiceDTO::fromArray(['user_id' => 1, 'seen_at' => '2026-10-09 10:00:00']),
            999999
        );
    }

    #[Test]
    public function it_does_not_sync_seen_at_when_the_user_does_not_have_the_achievement()
    {
        $achievement = Achievement::factory()->create();
        $user = User::factory()->create();

        $repository = Mockery::mock(AchievementRepositoryInterface::class);
        $repository->shouldReceive('getAchievementById')->once()->andReturn($achievement);
        $repository->shouldNotReceive('syncAchievementUsers');

        $this->expectException(ValidationException::class);

        $this->makeService($repository)->updateSeenAt(
            AchievementServiceDTO::fromArray(['user_id' => $user->id, 'seen_at' => '2026-10-09 10:00:00']),
            $achievement->id
        );
    }
}
