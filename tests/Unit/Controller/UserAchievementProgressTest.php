<?php

namespace Controller;

use App\Enums\AchievementMetrics;
use App\Enums\RoleNames;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Models\Course;
use App\Models\ExamAttempt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserAchievementProgressTest extends TestCase
{
    private const URL = '/api/user-achievements/progress';
    private const HEADERS = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];

    private function achievement(string $family, string $level, AchievementMetrics $metric, int $target, array $attributes = []): Achievement
    {
        $achievement = Achievement::factory()->create(array_merge(['family_key' => $family, 'level' => $level], $attributes));
        AchievementCriteria::create([
            'achievement_id' => $achievement->id,
            'metric' => $metric,
            'target_value' => $target,
        ]);

        return $achievement;
    }

    private function completeCourses(User $user, int $count): void
    {
        foreach (Course::factory()->count($count)->create() as $course) {
            $user->courses()->attach($course->id, ['completed_at' => now()]);
        }
    }

    private function progressOf(User $viewer, string $query = ''): array
    {
        $response = $this->actingAs($viewer)->getJson(self::URL . $query, self::HEADERS);
        $response->assertOk();

        return array_column($response->json('data'), null, 'family_key');
    }

    // ---------------------------------------------------------------- calculo

    #[Test]
    public function it_returns_the_next_level_of_the_family_with_the_percent_of_the_rule(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->completeCourses($student, 3);
        $bronze = $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 2);
        $silver = $this->achievement('cursos', 'silver', AchievementMetrics::COURSES_COMPLETED, 5);
        $student->achievements()->attach($bronze->id);

        $family = $this->progressOf($student)['cursos'];

        $this->assertSame($silver->id, $family['id']);
        $this->assertSame('silver', $family['level']);
        $this->assertSame(
            [['metric' => 'courses_completed', 'current' => 3, 'target' => 5, 'percent' => 60]],
            $family['rules']
        );
    }

    #[Test]
    public function it_follows_the_level_order_and_not_the_creation_order(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->achievement('cursos', 'gold', AchievementMetrics::COURSES_COMPLETED, 10);
        $this->achievement('cursos', 'platinum', AchievementMetrics::COURSES_COMPLETED, 20);
        $bronze = $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 1);

        $this->assertSame($bronze->id, $this->progressOf($student)['cursos']['id']);
    }

    #[Test]
    public function it_returns_the_first_level_when_the_user_has_none_of_the_family(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $bronze = $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 2);
        $this->achievement('cursos', 'silver', AchievementMetrics::COURSES_COMPLETED, 5);

        $family = $this->progressOf($student)['cursos'];

        $this->assertSame($bronze->id, $family['id']);
        $this->assertSame(0, $family['rules'][0]['percent']);
    }

    #[Test]
    public function it_omits_a_family_whose_levels_were_all_earned(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $bronze = $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 1);
        $silver = $this->achievement('cursos', 'silver', AchievementMetrics::COURSES_COMPLETED, 2);
        $student->achievements()->attach([$bronze->id, $silver->id]);
        $this->achievement('trilhas', 'bronze', AchievementMetrics::TRAILS_COMPLETED, 1);

        $families = $this->progressOf($student);

        $this->assertArrayNotHasKey('cursos', $families);
        $this->assertArrayHasKey('trilhas', $families);
    }

    #[Test]
    public function it_caps_the_percent_at_100(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->completeCourses($student, 4);
        $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 2);

        $rule = $this->progressOf($student)['cursos']['rules'][0];

        $this->assertSame(4, $rule['current']);
        $this->assertSame(100, $rule['percent']);
    }

    #[Test]
    public function it_rounds_the_percent_down(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->completeCourses($student, 1);
        $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 3);

        $this->assertSame(33, $this->progressOf($student)['cursos']['rules'][0]['percent']);
    }

    #[Test]
    public function it_treats_a_zero_target_as_complete_without_dividing_by_zero(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 0);

        $this->assertSame(100, $this->progressOf($student)['cursos']['rules'][0]['percent']);
    }

    #[Test]
    public function it_lists_every_rule_of_the_next_achievement(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->completeCourses($student, 1);
        $achievement = $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 4);
        AchievementCriteria::create([
            'achievement_id' => $achievement->id,
            'metric' => AchievementMetrics::TRAILS_COMPLETED,
            'target_value' => 2,
        ]);

        $rules = array_column($this->progressOf($student)['cursos']['rules'], null, 'metric');

        $this->assertCount(2, $rules);
        $this->assertSame(25, $rules['courses_completed']['percent']);
        $this->assertSame(0, $rules['trails_completed']['percent']);
    }

    #[Test]
    public function it_calculates_each_metric_from_its_own_source(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        ExamAttempt::factory()->count(2)->create(['user_id' => $student->id, 'passed' => true]);
        $this->achievement('provas', 'bronze', AchievementMetrics::EXAMS_PASSED, 4);
        $this->achievement('dias', 'bronze', AchievementMetrics::VIDEO_ACTIVE_DAYS, 3);
        $this->achievement('treinamentos', 'bronze', AchievementMetrics::TRAININGS_COMPLETED, 1);

        $families = $this->progressOf($student);

        $this->assertSame(50, $families['provas']['rules'][0]['percent']);
        $this->assertSame(0, $families['dias']['rules'][0]['current']);
        $this->assertSame(0, $families['treinamentos']['rules'][0]['current']);
    }

    #[Test]
    public function it_ignores_inactive_achievements(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 2, ['is_active' => false]);

        $this->assertSame([], $this->progressOf($student));
    }

    #[Test]
    public function the_response_exposes_only_the_documented_fields(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 2);

        $item = $this->progressOf($student)['cursos'];

        $this->assertEqualsCanonicalizing(
            ['id', 'family_key', 'name', 'level', 'icon_key', 'background_color', 'rules'],
            array_keys($item)
        );
        $this->assertEqualsCanonicalizing(['metric', 'current', 'target', 'percent'], array_keys($item['rules'][0]));
    }

    #[Test]
    public function exams_min_score_rules_come_without_current_and_percent(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        ExamAttempt::factory()->create(['user_id' => $student->id, 'passed' => true, 'score' => 90]);
        $this->achievement('nota', 'bronze', AchievementMetrics::EXAM_MIN_SCORE, 80);

        $rule = $this->progressOf($student)['nota']['rules'][0];

        $this->assertSame('exams_min_score', $rule['metric']);
        $this->assertSame(80, $rule['target']);
        $this->assertNull($rule['current']);
        $this->assertNull($rule['percent']);
    }

    // ---------------------------------------------------------------- quem consulta

    #[Test]
    public function a_student_always_receives_his_own_progress_even_asking_for_another_user(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $other = User::factory()->create();
        $this->completeCourses($other, 5);
        $this->completeCourses($student, 1);
        $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 5);

        $own = $this->progressOf($student, '?user_id=' . $other->id)['cursos']['rules'][0];

        $this->assertSame(1, $own['current']);
    }

    #[Test]
    #[DataProvider('adminAndDeveloper')]
    public function admin_and_developer_read_the_progress_of_the_given_user(string $role): void
    {
        $viewer = $this->authenticatedUser($role);
        $target = User::factory()->create();
        $this->completeCourses($target, 2);
        $this->achievement('cursos', 'bronze', AchievementMetrics::COURSES_COMPLETED, 4);

        $rule = $this->progressOf($viewer, '?user_id=' . $target->id)['cursos']['rules'][0];

        $this->assertSame(2, $rule['current']);
        $this->assertSame(50, $rule['percent']);
    }

    public static function adminAndDeveloper(): array
    {
        return [
            'admin' => [RoleNames::ADMIN->value],
            'developer' => [RoleNames::DEVELOPER->value],
        ];
    }

    #[Test]
    #[DataProvider('adminAndDeveloper')]
    public function admin_and_developer_must_send_a_user_id(string $role): void
    {
        $viewer = $this->authenticatedUser($role);

        $this->actingAs($viewer)->getJson(self::URL, self::HEADERS)->assertStatus(422);
    }

    #[Test]
    public function it_returns_422_for_a_user_that_does_not_exist(): void
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->actingAs($admin)->getJson(self::URL . '?user_id=999999', self::HEADERS)->assertStatus(422);
    }

    #[Test]
    #[DataProvider('deniedRoles')]
    public function other_roles_cannot_read_the_progress(string $role): void
    {
        $viewer = $this->authenticatedUser($role);

        $this->actingAs($viewer)->getJson(self::URL . '?user_id=' . $viewer->id, self::HEADERS)->assertStatus(403);
    }

    public static function deniedRoles(): array
    {
        return [
            'trainer' => [RoleNames::TRAINER->value],
            'director' => [RoleNames::DIRECTOR->value],
            'manager' => [RoleNames::MANAGER->value],
        ];
    }

    #[Test]
    public function it_requires_authentication(): void
    {
        $this->getJson(self::URL, ['Accept' => 'application/json'])->assertStatus(401);
    }

    // ---------------------------------------------------------------- desempenho

    #[Test]
    public function the_number_of_queries_does_not_grow_with_the_number_of_families(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->completeCourses($student, 2);

        $queriesFor = function () use ($student): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($student)->getJson(self::URL, self::HEADERS)->assertOk();
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $total;
        };

        foreach (range(1, 3) as $i) {
            $this->achievement("familia-$i", 'bronze', AchievementMetrics::COURSES_COMPLETED, 5);
            $this->achievement("familia-$i", 'silver', AchievementMetrics::COURSES_COMPLETED, 8);
        }
        $queriesFor(); // aquece o cache de permissoes, cujas queries so rodam na primeira requisicao
        $few = $queriesFor();

        foreach (range(4, 12) as $i) {
            $this->achievement("familia-$i", 'bronze', AchievementMetrics::COURSES_COMPLETED, 5);
            $this->achievement("familia-$i", 'silver', AchievementMetrics::COURSES_COMPLETED, 8);
        }
        $many = $queriesFor();

        $this->assertSame($few, $many, "Query count grew from {$few} to {$many} with more families");
    }

    #[Test]
    public function a_metric_shared_by_several_families_is_counted_only_once(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        foreach (range(1, 5) as $i) {
            $this->achievement("familia-$i", 'bronze', AchievementMetrics::COURSES_COMPLETED, 3);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($student)->getJson(self::URL, self::HEADERS)->assertOk();
        $courseCounts = collect(DB::getQueryLog())
            ->filter(fn ($query) => str_contains($query['query'], 'user_has_courses') && str_contains($query['query'], 'count(*)'))
            ->count();
        DB::disableQueryLog();

        $this->assertSame(1, $courseCounts);
    }

    // ---------------------------------------------------------------- por item

    private function itemAchievement(string $family, AchievementMetrics $metric, string $column, int $id): void
    {
        $achievement = $this->achievement($family, 'bronze', $metric, 1);
        AchievementCriteria::where('achievement_id', $achievement->id)->update([$column => $id]);
    }

    #[Test]
    public function an_item_rule_only_counts_that_item(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->completeCourses($student, 3);
        $done = $student->courses()->first();
        $attempt = ExamAttempt::factory()->create(['user_id' => $student->id, 'passed' => true]);
        $this->itemAchievement('feito', AchievementMetrics::COURSES_COMPLETED, 'course_id', $done->id);
        $this->itemAchievement('pendente', AchievementMetrics::COURSES_COMPLETED, 'course_id', Course::factory()->create()->id);
        $this->itemAchievement('prova', AchievementMetrics::EXAMS_PASSED, 'exam_id', $attempt->exam_id);
        $this->achievement('total', 'bronze', AchievementMetrics::COURSES_COMPLETED, 5);

        $families = $this->progressOf($student);

        $this->assertSame(1, $families['feito']['rules'][0]['current']);
        $this->assertSame(0, $families['pendente']['rules'][0]['current']);
        $this->assertSame(1, $families['prova']['rules'][0]['current']);
        $this->assertSame(3, $families['total']['rules'][0]['current']);
    }

    #[Test]
    public function the_number_of_queries_does_not_grow_with_the_number_of_item_rules(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $queries = function () use ($student): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->actingAs($student)->getJson(self::URL, self::HEADERS)->assertOk();
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $total;
        };
        $add = fn (int $i) => $this->itemAchievement("item-$i", AchievementMetrics::COURSES_COMPLETED, 'course_id', Course::factory()->create()->id);

        array_map($add, range(1, 2));
        $queries(); // aquece o cache de permissoes
        $few = $queries();
        array_map($add, range(3, 12));

        $this->assertSame($few, $queries());
    }
}
