<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Lesson;
use App\Models\User;
use App\Models\UserProgress;
use Illuminate\Support\Facades\Event;
use App\Events\ActivityStoreEvent;
use App\Events\UserCourseCompletedEvent;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Create de progresso sem is_completed. Sem mock: confere o que é gravado.
 */
class UserProgressCreateDefaultsTest extends TestCase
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

    private function student(): array
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $lesson = Lesson::factory()->create();
        $lesson->node->course->users()->attach($user->id);

        return [$user, $lesson];
    }

    private function create(User $user, array $payload): TestResponse
    {
        return $this->actingAs($user)->postJson('/api/users-progress/create', $payload, self::HEADERS);
    }

    #[Test]
    public function a_student_creates_progress_with_only_the_lesson_id(): void
    {
        [$user, $lesson] = $this->student();

        $this->create($user, ['lesson_id' => $lesson->id])->assertStatus(201);

        $progress = UserProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->firstOrFail();
        $this->assertFalse($progress->is_completed);
        $this->assertNull($progress->completed_at);
        $this->assertDatabaseHas('user_progress', ['id' => $progress->id, 'is_completed' => 0]);
    }

    #[Test]
    public function null_is_completed_is_treated_as_false(): void
    {
        [$user, $lesson] = $this->student();

        $this->create($user, ['lesson_id' => $lesson->id, 'is_completed' => null])->assertStatus(201);

        $this->assertDatabaseHas('user_progress', ['user_id' => $user->id, 'lesson_id' => $lesson->id, 'is_completed' => 0]);
    }

    #[Test]
    public function it_creates_with_an_integer_progress_time(): void
    {
        [$user, $lesson] = $this->student();

        $this->create($user, ['lesson_id' => $lesson->id, 'progress_time' => 125])->assertStatus(201);

        $this->assertDatabaseHas('user_progress', ['user_id' => $user->id, 'lesson_id' => $lesson->id, 'progress_time' => 125]);
    }

    #[Test]
    public function creating_with_is_completed_true_completes_the_lesson_and_sets_completed_at(): void
    {
        [$user, $lesson] = $this->student();

        $this->create($user, ['lesson_id' => $lesson->id, 'is_completed' => true])->assertStatus(201);

        $progress = UserProgress::where('user_id', $user->id)->where('lesson_id', $lesson->id)->firstOrFail();
        $this->assertTrue($progress->is_completed);
        $this->assertNotNull($progress->completed_at);
    }

    #[Test]
    public function create_and_then_update_with_is_completed_true_completes_the_lesson(): void
    {
        [$user, $lesson] = $this->student();
        $id = $this->create($user, ['lesson_id' => $lesson->id, 'progress_time' => 30])->assertStatus(201)->json('data.id');

        $this->actingAs($user)
            ->patchJson("/api/users-progress/$id", ['is_completed' => true, 'progress_time' => 60], self::HEADERS)
            ->assertOk();

        $progress = UserProgress::findOrFail($id);
        $this->assertTrue($progress->is_completed);
        $this->assertNotNull($progress->completed_at);
        $this->assertSame(60, $progress->progress_time);
    }

    #[Test]
    public function completed_at_in_the_body_is_still_rejected(): void
    {
        [$user, $lesson] = $this->student();

        $this->create($user, ['lesson_id' => $lesson->id, 'completed_at' => now()->toDateTimeString()])->assertStatus(422);

        $this->assertDatabaseMissing('user_progress', ['user_id' => $user->id, 'lesson_id' => $lesson->id]);
    }

    #[Test]
    public function the_old_is_complete_key_is_still_rejected(): void
    {
        [$user, $lesson] = $this->student();

        $this->create($user, ['lesson_id' => $lesson->id, 'is_complete' => true])->assertStatus(422);
    }
}
