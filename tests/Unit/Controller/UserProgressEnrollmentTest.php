<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Events\ActivityStoreEvent;
use App\Events\UserCourseCompletedEvent;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserProgress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Matrícula exigida no create de progresso e na troca de aula pelo update.
 * Sem mock do service: confere o que de fato é gravado.
 */
class UserProgressEnrollmentTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([ActivityStoreEvent::class, UserCourseCompletedEvent::class]);
    }

    public static function rolesThatNeedEnrollment(): array
    {
        return [
            'student' => [RoleNames::STUDENT->value],
            'trainer' => [RoleNames::TRAINER->value],
            'manager' => [RoleNames::MANAGER->value],
            'director' => [RoleNames::DIRECTOR->value],
        ];
    }

    public static function rolesThatBypassEnrollment(): array
    {
        return [
            'admin' => [RoleNames::ADMIN->value],
            'developer' => [RoleNames::DEVELOPER->value],
        ];
    }

    #[Test]
    #[DataProvider('rolesThatNeedEnrollment')]
    public function it_creates_progress_when_enrolled(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = $this->enrolledLesson($user);

        $this->createProgress($user, $lesson->id)->assertStatus(201);

        $this->assertDatabaseHas('user_progress', ['user_id' => $user->id, 'lesson_id' => $lesson->id]);
    }

    #[Test]
    #[DataProvider('rolesThatNeedEnrollment')]
    public function it_forbids_create_without_enrollment(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $lesson = Lesson::factory()->create();

        $this->createProgress($user, $lesson->id)->assertStatus(403);

        $this->assertDatabaseMissing('user_progress', ['user_id' => $user->id]);
    }

    #[Test]
    public function it_forbids_create_for_the_instructor_who_is_not_enrolled(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = Lesson::factory()->create();
        $lesson->node->course->update(['instructor_id' => $trainer->id]);

        $this->createProgress($trainer, $lesson->id)->assertStatus(403);
    }

    #[Test]
    public function it_forbids_create_when_the_enrollment_was_removed(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson = $this->enrolledLesson($student);
        // Direto na tabela: `deleted_at` não é fillable no pivot, então updateExistingPivot o ignora.
        DB::table('user_has_courses')->where('user_id', $student->id)->update(['deleted_at' => now()]);
        $this->assertSoftDeleted('user_has_courses', ['user_id' => $student->id]);

        $this->createProgress($student, $lesson->id)->assertStatus(403);
    }

    #[Test]
    #[DataProvider('rolesThatBypassEnrollment')]
    public function it_creates_progress_without_enrollment_for_admin_roles(string $role): void
    {
        $user = $this->authenticatedUser($role);

        $this->createProgress($user, Lesson::factory()->create()->id)->assertStatus(201);
    }

    #[Test]
    public function it_returns_422_for_a_lesson_that_does_not_exist(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $response = $this->createProgress($student, 999999)->assertStatus(422);

        $this->assertArrayHasKey('lesson_id', $response->json('data.error'));
    }

    #[Test]
    public function it_forbids_moving_progress_to_a_lesson_without_enrollment(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $progress = $this->progressFor($student, $this->enrolledLesson($student));
        $otherLesson = Lesson::factory()->create();

        $this->updateProgress($student, $progress, ['lesson_id' => $otherLesson->id])->assertStatus(403);

        $this->assertDatabaseMissing('user_progress', ['lesson_id' => $otherLesson->id]);
    }

    #[Test]
    public function it_allows_moving_progress_to_an_enrolled_lesson(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $progress = $this->progressFor($student, $this->enrolledLesson($student));
        $otherLesson = $this->enrolledLesson($student);

        $this->updateProgress($student, $progress, ['lesson_id' => $otherLesson->id])->assertSuccessful();

        $this->assertDatabaseHas('user_progress', ['id' => $progress->id, 'lesson_id' => $otherLesson->id]);
    }

    #[Test]
    public function it_does_not_check_enrollment_when_the_update_keeps_the_lesson(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $progress = $this->progressFor($student, Lesson::factory()->create());

        $this->updateProgress($student, $progress, ['progress_time' => 30])->assertSuccessful();
    }

    #[Test]
    #[DataProvider('rolesThatNeedEnrollment')]
    public function it_forbids_updating_another_users_progress(string $role): void
    {
        $user = $this->authenticatedUser($role);
        $owner = $this->authenticatedUser(RoleNames::STUDENT->value);
        $progress = $this->progressFor($owner, $this->enrolledLesson($owner));

        $this->updateProgress($user, $progress, ['progress_time' => 30])->assertStatus(403);

        $this->assertDatabaseHas('user_progress', ['id' => $progress->id, 'progress_time' => 10]);
    }

    private function enrolledLesson(User $user): Lesson
    {
        $lesson = Lesson::factory()->create();
        $lesson->node->course->users()->attach($user->id);

        return $lesson;
    }

    private function progressFor(User $user, Lesson $lesson): UserProgress
    {
        return UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'progress_time' => 10,
            'is_completed' => false,
            'completed_at' => null,
        ]);
    }

    private function createProgress(User $user, int $lessonId): TestResponse
    {
        return $this->actingAs($user)->postJson(
            '/api/users-progress/create',
            ['lesson_id' => $lessonId, 'is_completed' => false],
            self::HEADERS
        );
    }

    private function updateProgress(User $user, UserProgress $progress, array $payload): TestResponse
    {
        return $this->actingAs($user)->patchJson("/api/users-progress/{$progress->id}", $payload, self::HEADERS);
    }
}
