<?php

namespace Repository;

use App\Models\Activity;
use App\Models\Course;
use App\Models\ExamAttempt;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use App\Models\UserProgress;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use App\Repositories\Contracts\TrainingRepositoryInterface;
use App\Repositories\Contracts\User\UserRepositoryInterface;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * As contagens count* alimentam o progresso e precisam bater com os metodos get*
 * que o motor de concessao usa (->count()).
 */
class UserAchievementMetricCountsTest extends TestCase
{
    private UserRepositoryInterface $users;
    private TrainingRepositoryInterface $trainings;
    private ActivityRepositoryInterface $activities;

    protected function setUp(): void
    {
        parent::setUp();
        $this->users = app(UserRepositoryInterface::class);
        $this->trainings = app(TrainingRepositoryInterface::class);
        $this->activities = app(ActivityRepositoryInterface::class);
    }

    // ---------------------------------------------------------------- courses_completed

    #[Test]
    public function it_counts_only_the_completed_courses_of_the_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $completed = Course::factory()->count(2)->create();
        $pending = Course::factory()->create();

        foreach ($completed as $course) {
            $user->courses()->attach($course->id, ['completed_at' => now()]);
            $other->courses()->attach($course->id, ['completed_at' => now()]);
        }
        $user->courses()->attach($pending->id);

        $this->assertSame(2, $this->users->countUserCoursesCompleted($user));
        $this->assertSame($this->users->getUserCoursesCompleted($user)->count(), $this->users->countUserCoursesCompleted($user));
    }

    #[Test]
    public function it_counts_zero_courses_for_a_user_without_enrollments(): void
    {
        $this->assertSame(0, $this->users->countUserCoursesCompleted(User::factory()->create()));
    }

    // ---------------------------------------------------------------- trails_completed

    #[Test]
    public function it_counts_only_the_completed_trails_of_the_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $done = Trail::factory()->count(2)->create(['created_by' => $user->id]);
        Trail::factory()->create(['created_by' => $user->id]);
        Trail::factory()->create(['created_by' => $other->id]);
        DB::table('trails')->whereIn('id', $done->pluck('id'))->update(['completed_at' => now()]);
        DB::table('trails')->where('created_by', $other->id)->update(['completed_at' => now()]);

        $this->assertSame(2, $this->users->countUserTrailsCompleted($user));
        $this->assertSame($this->users->getUserTrailsCompleted($user)->count(), $this->users->countUserTrailsCompleted($user));
    }

    // ---------------------------------------------------------------- exams_passed

    #[Test]
    public function it_counts_only_the_passed_exam_attempts_of_the_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        ExamAttempt::factory()->count(2)->create(['user_id' => $user->id, 'passed' => true]);
        ExamAttempt::factory()->create(['user_id' => $user->id, 'passed' => false]);
        ExamAttempt::factory()->create(['user_id' => $other->id, 'passed' => true]);

        $this->assertSame(2, $this->users->countUserExamAttemptsPassed($user));
        $this->assertSame($this->users->getUserExamAttemptPassed($user)->count(), $this->users->countUserExamAttemptsPassed($user));
    }

    #[Test]
    public function failed_attempts_are_not_counted_as_passed(): void
    {
        $user = User::factory()->create();
        ExamAttempt::factory()->count(3)->create(['user_id' => $user->id, 'passed' => false]);

        $this->assertSame(0, $this->users->countUserExamAttemptsPassed($user));
    }

    // ---------------------------------------------------------------- exams_min_score

    #[Test]
    public function it_counts_passed_attempts_with_score_at_or_above_the_minimum(): void
    {
        $user = User::factory()->create();
        foreach ([60, 80, 90] as $score) {
            ExamAttempt::factory()->create(['user_id' => $user->id, 'passed' => true, 'score' => $score]);
        }
        ExamAttempt::factory()->create(['user_id' => $user->id, 'passed' => false, 'score' => 95]);

        $this->assertSame(2, $this->users->countUserExamAttemptsPassedWithMinScore($user, 80));
        $this->assertSame(
            $this->users->getUserExamAttemptPassed($user)->where('score', '>=', 80)->count(),
            $this->users->countUserExamAttemptsPassedWithMinScore($user, 80)
        );
    }

    // ---------------------------------------------------------------- video_active_days

    #[Test]
    public function it_counts_distinct_days_with_activity_on_the_progress_of_the_user(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $progress = UserProgress::factory()->create(['user_id' => $user->id]);
        $otherProgress = UserProgress::factory()->create(['user_id' => $other->id]);

        foreach (['2026-03-10 08:00:00', '2026-03-10 20:00:00', '2026-03-11 09:00:00'] as $date) {
            Activity::factory()->create([
                'user_progress_id' => $progress->id,
                'exam_attempt_id' => null,
                'created_at' => $date,
            ]);
        }
        Activity::factory()->create([
            'user_progress_id' => $otherProgress->id,
            'exam_attempt_id' => null,
            'created_at' => '2026-03-12 09:00:00',
        ]);

        $this->assertSame(2, $this->users->countUserProgressDaily($user));
        $this->assertSame($this->activities->getUserProgressDaily($user->id)->count(), $this->users->countUserProgressDaily($user));
    }

    #[Test]
    public function it_counts_zero_active_days_without_activity(): void
    {
        $this->assertSame(0, $this->users->countUserProgressDaily(User::factory()->create()));
    }

    // ---------------------------------------------------------------- trainings_completed

    #[Test]
    public function it_counts_only_the_trainings_whose_courses_were_all_completed(): void
    {
        $user = User::factory()->create();

        $complete = Training::factory()->create();
        $partial = Training::factory()->create();
        Training::factory()->create(); // sem cursos nunca conta

        $completeCourses = Course::factory()->count(2)->create(['training_id' => $complete->id]);
        $partialCourses = Course::factory()->count(2)->create(['training_id' => $partial->id]);

        foreach ($completeCourses as $course) {
            $user->courses()->attach($course->id, ['completed_at' => now()]);
        }
        $user->courses()->attach($partialCourses[0]->id, ['completed_at' => now()]);

        $this->assertSame(1, $this->trainings->countUserTrainingsCompleted($user));
        $this->assertSame(
            $this->trainings->getUserTrainingsCompleted($user)->count(),
            $this->trainings->countUserTrainingsCompleted($user)
        );
    }

    #[Test]
    public function it_counts_zero_trainings_when_the_user_completed_no_course(): void
    {
        Course::factory()->create();

        $this->assertSame(0, $this->trainings->countUserTrainingsCompleted(User::factory()->create()));
    }
}
