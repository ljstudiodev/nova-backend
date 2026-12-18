<?php

namespace Repository;

use App\DTO\Repository\Achievement\AchievementCriteriaRepositoryDTO;
use App\DTO\Repository\Achievement\UserAchievementRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Implementation\Achievement\AchievementCriteriaRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaRepositoryTest extends TestCase
{
    private AchievementCriteriaRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(AchievementCriteriaRepository::class);
    }

    private function noFilters(): AchievementCriteriaRepositoryDTO
    {
        return AchievementCriteriaRepositoryDTO::fromArray([]);
    }

    #[Test]
    public function it_lists_all_criteria_when_no_filters_are_applied()
    {
        AchievementCriteria::factory()->count(3)->create();

        $result = $this->repository->getAchievementCriteria($this->noFilters());

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertEquals(3, $result->total());
    }

    #[Test]
    public function it_filters_by_achievement_id_as_scalar_and_array()
    {
        $achievement1 = Achievement::factory()->create();
        $achievement2 = Achievement::factory()->create();
        $achievement3 = Achievement::factory()->create();
        AchievementCriteria::factory()->create(['achievement_id' => $achievement1->id]);
        AchievementCriteria::factory()->create(['achievement_id' => $achievement2->id]);
        AchievementCriteria::factory()->create(['achievement_id' => $achievement3->id]);

        $scalar = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['achievement_id' => $achievement1->id])
        );
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['achievement_id' => [$achievement1->id, $achievement2->id]])
        );
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_filters_by_metric_as_scalar_and_array()
    {
        AchievementCriteria::factory()->create(['metric' => 'courses_completed']);
        AchievementCriteria::factory()->create(['metric' => 'exams_passed']);
        AchievementCriteria::factory()->create(['metric' => 'trails_completed']);

        $scalar = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['metric' => 'courses_completed'])
        );
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['metric' => ['courses_completed', 'exams_passed']])
        );
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_filters_by_course_id_as_scalar_and_array()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        AchievementCriteria::factory()->create(['course_id' => $course1->id]);
        AchievementCriteria::factory()->create(['course_id' => $course2->id]);
        AchievementCriteria::factory()->create(['course_id' => null]);

        $scalar = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['course_id' => $course1->id])
        );
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['course_id' => [$course1->id, $course2->id]])
        );
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_filters_by_trail_id_as_scalar_and_array()
    {
        $trail1 = Trail::factory()->create();
        $trail2 = Trail::factory()->create();
        AchievementCriteria::factory()->create(['trail_id' => $trail1->id]);
        AchievementCriteria::factory()->create(['trail_id' => $trail2->id]);
        AchievementCriteria::factory()->create(['trail_id' => null]);

        $scalar = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['trail_id' => $trail1->id])
        );
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['trail_id' => [$trail1->id, $trail2->id]])
        );
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_filters_by_training_id_as_scalar_and_array()
    {
        $training1 = Training::factory()->create();
        $training2 = Training::factory()->create();
        AchievementCriteria::factory()->create(['training_id' => $training1->id]);
        AchievementCriteria::factory()->create(['training_id' => $training2->id]);
        AchievementCriteria::factory()->create(['training_id' => null]);

        $scalar = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['training_id' => $training1->id])
        );
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['training_id' => [$training1->id, $training2->id]])
        );
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_filters_by_exam_id_as_scalar_and_array()
    {
        $exam1 = Exam::factory()->create();
        $exam2 = Exam::factory()->create();
        AchievementCriteria::factory()->create(['exam_id' => $exam1->id]);
        AchievementCriteria::factory()->create(['exam_id' => $exam2->id]);
        AchievementCriteria::factory()->create(['exam_id' => null]);

        $scalar = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['exam_id' => $exam1->id])
        );
        $this->assertEquals(1, $scalar->total());

        $array = $this->repository->getAchievementCriteria(
            AchievementCriteriaRepositoryDTO::fromArray(['exam_id' => [$exam1->id, $exam2->id]])
        );
        $this->assertEquals(2, $array->total());
    }

    #[Test]
    public function it_orders_by_the_given_column_and_direction()
    {
        AchievementCriteria::factory()->create(['target_value' => 20]);
        AchievementCriteria::factory()->create(['target_value' => 10]);
        AchievementCriteria::factory()->create(['target_value' => 30]);

        $dto = AchievementCriteriaRepositoryDTO::fromArray(['orderColumn' => 'target_value', 'orderDirection' => OrderDirection::ASC]);
        $result = $this->repository->getAchievementCriteria($dto);

        $this->assertEquals([10, 20, 30], $result->pluck('target_value')->all());
    }

    #[Test]
    public function it_defaults_ordering_to_id_ascending_when_not_specified()
    {
        $first = AchievementCriteria::factory()->create();
        $second = AchievementCriteria::factory()->create();

        $result = $this->repository->getAchievementCriteria($this->noFilters());

        $this->assertEquals([$first->id, $second->id], $result->pluck('id')->all());
    }

    #[Test]
    public function it_returns_all_results_when_perpage_is_all()
    {
        AchievementCriteria::factory()->count(15)->create();

        $dto = AchievementCriteriaRepositoryDTO::fromArray(['perPage' => 'all']);
        $result = $this->repository->getAchievementCriteria($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertCount(15, $result);
    }

    #[Test]
    public function it_paginates_with_the_given_perpage()
    {
        AchievementCriteria::factory()->count(15)->create();

        $dto = AchievementCriteriaRepositoryDTO::fromArray(['perPage' => 5]);
        $result = $this->repository->getAchievementCriteria($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(5, $result->items());
        $this->assertEquals(15, $result->total());
    }

    #[Test]
    public function it_defaults_perpage_to_ten_when_not_specified()
    {
        AchievementCriteria::factory()->count(15)->create();

        $result = $this->repository->getAchievementCriteria($this->noFilters());

        $this->assertCount(10, $result->items());
    }

    #[Test]
    public function it_finds_a_criteria_by_id()
    {
        $criteria = AchievementCriteria::factory()->create();

        $result = $this->repository->getAchievementCriteriaById($criteria->id);

        $this->assertTrue($criteria->is($result));
    }

    #[Test]
    public function it_throws_model_not_found_when_the_criteria_does_not_exist()
    {
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        $this->repository->getAchievementCriteriaById(999999);
    }

    #[Test]
    public function it_creates_a_criteria()
    {
        $achievement = Achievement::factory()->create();

        $dto = AchievementCriteriaRepositoryDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $result = $this->repository->create($dto);

        $this->assertInstanceOf(AchievementCriteria::class, $result);
        $this->assertDatabaseHas('achievement_criteria', [
            'id' => $result->id,
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);
    }

    #[Test]
    public function it_updates_only_the_provided_fields_and_keeps_the_rest()
    {
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $dto = AchievementCriteriaRepositoryDTO::fromArray(['target_value' => 25]);
        $result = $this->repository->update($dto, $criteria);

        $this->assertEquals($achievement->id, $result->achievement_id);
        $this->assertEquals('courses_completed', $result->metric->value);
        $this->assertEquals(25, $result->target_value);
        $this->assertDatabaseHas('achievement_criteria', [
            'id' => $criteria->id,
            'target_value' => 25,
        ]);
    }

    #[Test]
    public function it_deletes_a_criteria()
    {
        $criteria = AchievementCriteria::factory()->create();

        $this->repository->delete($criteria);

        $this->assertSoftDeleted('achievement_criteria', ['id' => $criteria->id]);
    }

    #[Test]
    public function it_attaches_the_achievement_to_the_user()
    {
        $user = User::factory()->create();
        $achievement = Achievement::factory()->create();

        $this->repository->addUserAchievement(
            UserAchievementRepositoryDTO::fromArray(['user_id' => $user->id, 'achievement_id' => $achievement->id]),
            $achievement
        );

        $this->assertDatabaseHas('user_has_achievements', [
            'user_id' => $user->id,
            'achievement_id' => $achievement->id,
        ]);
    }

    #[Test]
    public function it_does_not_duplicate_the_pivot_row_when_called_twice()
    {
        $user = User::factory()->create();
        $achievement = Achievement::factory()->create();
        $dto = UserAchievementRepositoryDTO::fromArray(['user_id' => $user->id, 'achievement_id' => $achievement->id]);

        $this->repository->addUserAchievement($dto, $achievement);
        $this->repository->addUserAchievement($dto, $achievement);

        $this->assertEquals(
            1,
            \DB::table('user_has_achievements')
                ->where('user_id', $user->id)
                ->where('achievement_id', $achievement->id)
                ->count()
        );
    }
}
