<?php

namespace Service;

use App\Actions\Contracts\AchievementCriteriaValueActionInterface;
use App\DTO\Repository\Achievement\AchievementCriteriaRepositoryDTO;
use App\DTO\Service\Achievement\AchievementCriteriaServiceDTO;
use App\DTO\Service\User\UserAchievementServiceDTO;
use App\Enums\AchievementMetrics;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Contracts\Achievement\AchievementCriteriaRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use App\Services\Implementation\Achievement\AchievementCriteriaService;
use App\Validators\Achievement\AchievementCriteriaValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaServiceTest extends TestCase
{
    private function makeService(AchievementCriteriaRepositoryInterface $repository): AchievementCriteriaService
    {
        return new AchievementCriteriaService(
            $repository,
            new AchievementCriteriaValidator(),
            app(UserRepositoryInterface::class),
            app(AchievementCriteriaValueActionInterface::class),
        );
    }

    // ---- list ------------------------------------------------------------

    #[Test]
    public function it_lists_achievement_criteria_from_repository()
    {
        $paginated = new LengthAwarePaginator([], 0, 10, 1);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteria')
            ->once()
            ->with(Mockery::type(AchievementCriteriaRepositoryDTO::class))
            ->andReturn($paginated);

        $service = $this->makeService($repository);
        $result = $service->list(AchievementCriteriaServiceDTO::fromArray([]));

        $this->assertSame($paginated, $result);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_list_filters_before_calling_repository()
    {
        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldNotReceive('getAchievementCriteria');

        $service = $this->makeService($repository);

        $this->expectException(ValidationException::class);
        $service->list(AchievementCriteriaServiceDTO::fromArray(['metric' => 'not-a-metric']));
    }

    // ---- show --------------------------------------------------------------

    #[Test]
    public function it_shows_an_achievement_criteria_by_id()
    {
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create(['achievement_id' => $achievement->id]);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteriaById')
            ->once()
            ->with($criteria->id)
            ->andReturn($criteria);

        $service = $this->makeService($repository);
        $result = $service->show($criteria->id);

        $this->assertSame($criteria, $result);
    }

    #[Test]
    public function it_throws_model_not_found_when_showing_a_nonexistent_id()
    {
        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteriaById')
            ->once()
            ->with(999999)
            ->andThrow(new ModelNotFoundException());

        $service = $this->makeService($repository);

        $this->expectException(ModelNotFoundException::class);
        $service->show(999999);
    }

    // ---- create --------------------------------------------------------------

    #[Test]
    public function it_creates_an_achievement_criteria()
    {
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->make(['achievement_id' => $achievement->id]);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('create')
            ->once()
            ->with(Mockery::type(AchievementCriteriaRepositoryDTO::class))
            ->andReturn($criteria);

        $service = $this->makeService($repository);
        $result = $service->create(AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]));

        $this->assertSame($criteria, $result);
    }

    #[Test]
    public function it_throws_validation_exception_for_invalid_create_payload_before_calling_repository()
    {
        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        $service = $this->makeService($repository);

        $this->expectException(ValidationException::class);
        $service->create(AchievementCriteriaServiceDTO::fromArray([]));
    }

    #[Test]
    public function it_rejects_creating_a_duplicate_achievement_id_metric_target_value_combination()
    {
        $achievement = Achievement::factory()->create();
        AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldNotReceive('create');

        $service = $this->makeService($repository);

        $this->expectException(ValidationException::class);
        $service->create(AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]));
    }

    // ---- update --------------------------------------------------------------

    #[Test]
    public function it_updates_an_achievement_criteria()
    {
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create(['achievement_id' => $achievement->id]);
        $updated = AchievementCriteria::factory()->make(['target_value' => 99]);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteriaById')
            ->once()
            ->with($criteria->id)
            ->andReturn($criteria);
        $repository->shouldReceive('update')
            ->once()
            ->with(Mockery::type(AchievementCriteriaRepositoryDTO::class), $criteria)
            ->andReturn($updated);

        $service = $this->makeService($repository);
        $result = $service->update(AchievementCriteriaServiceDTO::fromArray(['target_value' => 99]), $criteria->id);

        $this->assertSame($updated, $result);
    }

    #[Test]
    public function it_allows_keeping_the_same_values_on_update_without_triggering_the_unique_check_against_itself()
    {
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteriaById')
            ->once()
            ->with($criteria->id)
            ->andReturn($criteria);
        $repository->shouldReceive('update')
            ->once()
            ->with(Mockery::type(AchievementCriteriaRepositoryDTO::class), $criteria)
            ->andReturn($criteria);

        $service = $this->makeService($repository);
        $result = $service->update(AchievementCriteriaServiceDTO::fromArray(['target_value' => 10]), $criteria->id);

        $this->assertSame($criteria, $result);
    }

    #[Test]
    public function it_throws_model_not_found_when_updating_a_nonexistent_id()
    {
        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteriaById')
            ->once()
            ->with(999999)
            ->andThrow(new ModelNotFoundException());
        $repository->shouldNotReceive('update');

        $service = $this->makeService($repository);

        $this->expectException(ModelNotFoundException::class);
        $service->update(AchievementCriteriaServiceDTO::fromArray(['target_value' => 20]), 999999);
    }

    #[Test]
    public function it_rejects_updating_to_a_combination_already_used_by_another_criteria()
    {
        $achievement = Achievement::factory()->create();
        AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);
        $criteria = AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'exams_passed',
            'target_value' => 20,
        ]);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteriaById')
            ->once()
            ->with($criteria->id)
            ->andReturn($criteria);
        $repository->shouldNotReceive('update');

        $service = $this->makeService($repository);

        $this->expectException(ValidationException::class);
        $service->update(AchievementCriteriaServiceDTO::fromArray(['metric' => 'courses_completed', 'target_value' => 10]), $criteria->id);
    }

    // ---- delete --------------------------------------------------------------

    #[Test]
    public function it_deletes_an_achievement_criteria()
    {
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create(['achievement_id' => $achievement->id]);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteriaById')
            ->once()
            ->with($criteria->id)
            ->andReturn($criteria);
        $repository->shouldReceive('delete')
            ->once()
            ->with($criteria);

        $service = $this->makeService($repository);
        $service->delete($criteria->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_throws_model_not_found_when_deleting_a_nonexistent_id()
    {
        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteriaById')
            ->once()
            ->with(999999)
            ->andThrow(new ModelNotFoundException());
        $repository->shouldNotReceive('delete');

        $service = $this->makeService($repository);

        $this->expectException(ModelNotFoundException::class);
        $service->delete(999999);
    }

    // ---- addUserAchievement --------------------------------------------------------------

    /** @param array<int, array{0: string, 1: int, 2?: array}> $rules métrica, meta e colunas extras */
    private function achievementWith(array ...$rules): Achievement
    {
        $achievement = Achievement::factory()->create();
        foreach ($rules as $rule) {
            AchievementCriteria::factory()->create(array_merge(
                ['achievement_id' => $achievement->id, 'metric' => $rule[0], 'target_value' => $rule[1]],
                $rule[2] ?? [],
            ));
        }

        return $achievement;
    }

    private function completeCourses(User $user, int $count): void
    {
        foreach (Course::factory()->count($count)->create() as $course) {
            $user->courses()->attach($course->id, ['completed_at' => now()]);
        }
    }

    private function passExams(User $user, int ...$scores): void
    {
        foreach ($scores as $score) {
            ExamAttempt::factory()->create(['user_id' => $user->id, 'passed' => true, 'score' => $score]);
        }
    }

    private function check(User $user, AchievementMetrics $metric): void
    {
        app(AchievementCriteriaService::class)->addUserAchievement(UserAchievementServiceDTO::fromArray([
            'user_id' => $user->id,
            'metric' => $metric,
        ]));
    }

    private function earnedBy(User $user): array
    {
        return $user->achievements()->orderBy('achievements.id')->pluck('achievements.id')->all();
    }

    #[Test]
    public function it_grants_a_single_criterion_achievement_when_the_target_is_met()
    {
        $user = User::factory()->create();
        $achievement = $this->achievementWith(['courses_completed', 3]);
        $this->completeCourses($user, 3);

        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame([$achievement->id], $this->earnedBy($user));
    }

    #[Test]
    public function it_does_not_grant_a_single_criterion_achievement_below_the_target()
    {
        $user = User::factory()->create();
        $this->achievementWith(['courses_completed', 3]);
        $this->completeCourses($user, 2);

        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame([], $this->earnedBy($user));
    }

    #[Test]
    public function it_does_not_grant_when_only_one_of_two_criteria_is_met()
    {
        $user = User::factory()->create();
        $this->achievementWith(['courses_completed', 2], ['exams_passed', 1]);
        $this->completeCourses($user, 2);

        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame([], $this->earnedBy($user));
    }

    #[Test]
    public function it_grants_when_the_second_criterion_is_met_by_an_event_of_another_metric()
    {
        $user = User::factory()->create();
        $achievement = $this->achievementWith(['courses_completed', 2], ['exams_passed', 1]);
        $this->completeCourses($user, 2);
        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->passExams($user, 70);
        $this->check($user, AchievementMetrics::EXAMS_PASSED);

        $this->assertSame([$achievement->id], $this->earnedBy($user));
    }

    #[Test]
    public function it_does_not_duplicate_nor_reevaluate_an_earned_achievement()
    {
        $user = User::factory()->create();
        $achievement = $this->achievementWith(['courses_completed', 1]);
        $this->completeCourses($user, 1);
        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldReceive('getAchievementCriteria')
            ->once()
            ->andReturn(new Collection($achievement->criteria));
        $repository->shouldNotReceive('addUserAchievement');
        $this->makeService($repository)->addUserAchievement(UserAchievementServiceDTO::fromArray([
            'user_id' => $user->id,
            'metric' => AchievementMetrics::COURSES_COMPLETED,
        ]));

        $this->assertSame([$achievement->id], $this->earnedBy($user));
    }

    #[Test]
    #[DataProvider('minScoreCases')]
    public function it_evaluates_exams_min_score_together_with_another_criterion(
        array $scores,
        int $courses,
        bool $granted
    ) {
        $user = User::factory()->create();
        $achievement = $this->achievementWith(['exams_min_score', 80], ['courses_completed', 1]);
        $this->passExams($user, ...$scores);
        $this->completeCourses($user, $courses);

        $this->check($user, AchievementMetrics::EXAM_MIN_SCORE);
        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame($granted ? [$achievement->id] : [], $this->earnedBy($user));
    }

    public static function minScoreCases(): array
    {
        return [
            'nota exatamente na meta e curso' => [[80], 1, true],
            'varias notas acima e curso' => [[85, 95], 1, true],
            'nota abaixo e curso' => [[50, 79], 1, false],
            'sem tentativas e curso' => [[], 1, false],
            'nota acima sem curso' => [[90], 0, false],
        ];
    }

    #[Test]
    public function it_ignores_a_failed_attempt_with_score_above_the_minimum()
    {
        $user = User::factory()->create();
        $this->achievementWith(['exams_min_score', 80]);
        ExamAttempt::factory()->create(['user_id' => $user->id, 'passed' => false, 'score' => 95]);

        $this->check($user, AchievementMetrics::EXAM_MIN_SCORE);

        $this->assertSame([], $this->earnedBy($user));
    }

    #[Test]
    public function it_grants_only_the_achievements_whose_target_was_met_when_they_share_the_metric()
    {
        $user = User::factory()->create();
        $low = $this->achievementWith(['courses_completed', 1]);
        $this->achievementWith(['courses_completed', 10]);
        $this->completeCourses($user, 3);

        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame([$low->id], $this->earnedBy($user));
    }

    #[Test]
    public function it_does_not_grant_an_inactive_achievement()
    {
        $user = User::factory()->create();
        $inactive = $this->achievementWith(['courses_completed', 1]);
        $inactive->update(['is_active' => false]);
        $active = $this->achievementWith(['courses_completed', 1]);
        $this->completeCourses($user, 1);

        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame([$active->id], $this->earnedBy($user));
    }

    #[Test]
    public function it_ignores_a_deleted_criterion_and_a_deleted_achievement()
    {
        $user = User::factory()->create();
        $achievement = $this->achievementWith(['courses_completed', 1], ['exams_passed', 5]);
        $achievement->criteria()->where('metric', 'exams_passed')->first()->delete();
        $this->achievementWith(['courses_completed', 1])->delete();
        $this->completeCourses($user, 1);

        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame([$achievement->id], $this->earnedBy($user));
    }

    #[Test]
    public function it_does_nothing_when_no_criteria_match_the_metric()
    {
        $user = User::factory()->create();
        $this->achievementWith(['exams_passed', 0]);

        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame([], $this->earnedBy($user));
    }

    #[Test]
    public function it_throws_validation_exception_when_user_id_does_not_exist()
    {
        $repository = Mockery::mock(AchievementCriteriaRepositoryInterface::class);
        $repository->shouldNotReceive('getAchievementCriteria');
        $repository->shouldNotReceive('addUserAchievement');

        $service = $this->makeService($repository);

        $this->expectException(ValidationException::class);
        $service->addUserAchievement(UserAchievementServiceDTO::fromArray([
            'user_id' => 999999,
            'metric' => AchievementMetrics::COURSES_COMPLETED,
        ]));
    }

    // ---- addUserAchievement: criterio por item ------------------------------

    public static function itemMetrics(): array
    {
        return [
            'curso' => ['courses_completed', 'course_id'],
            'trilha' => ['trails_completed', 'trail_id'],
            'treinamento' => ['trainings_completed', 'training_id'],
            'prova' => ['exams_passed', 'exam_id'],
        ];
    }

    /** Cria dois itens, conclui o primeiro pelo usuário e devolve os ids [concluído, pendente]. */
    private function completeOneOfTwoItems(User $user, string $metric): array
    {
        if ($metric === 'courses_completed') {
            [$done, $pending] = Course::factory()->count(2)->create()->all();
            $user->courses()->attach($done->id, ['completed_at' => now()]);
        } elseif ($metric === 'trails_completed') {
            [$done, $pending] = Trail::factory()->count(2)->create(['created_by' => $user->id])->all();
            $done->forceFill(['completed_at' => now()])->save();
        } elseif ($metric === 'trainings_completed') {
            [$done, $pending] = Training::factory()->count(2)->create()->all();
            $user->courses()->attach(Course::factory()->create(['training_id' => $done->id])->id, ['completed_at' => now()]);
            Course::factory()->create(['training_id' => $pending->id]);
        } else {
            [$done, $pending] = Exam::factory()->count(2)->create()->all();
            ExamAttempt::factory()->create(['user_id' => $user->id, 'exam_id' => $done->id, 'passed' => true]);
        }

        return [$done->id, $pending->id];
    }

    #[Test]
    #[DataProvider('itemMetrics')]
    public function it_grants_an_item_criterion_only_for_that_item(string $metric, string $column)
    {
        $user = User::factory()->create();
        [$done, $pending] = $this->completeOneOfTwoItems($user, $metric);
        $earned = $this->achievementWith([$metric, 1, [$column => $done]]);
        $this->achievementWith([$metric, 1, [$column => $pending]]);

        $this->check($user, AchievementMetrics::from($metric));

        $this->assertSame([$earned->id], $this->earnedBy($user));
    }

    #[Test]
    public function it_evaluates_every_criterion_of_the_metric_and_not_only_the_first_page()
    {
        $user = User::factory()->create();
        AchievementCriteria::factory()->count(12)->create(['target_value' => 1]);
        $this->completeCourses($user, 1);

        $this->check($user, AchievementMetrics::COURSES_COMPLETED);

        $this->assertSame(12, $user->achievements()->count());
    }
}
