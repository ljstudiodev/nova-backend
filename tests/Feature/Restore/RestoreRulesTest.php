<?php

namespace Tests\Feature\Restore;

use App\Enums\RoleNames;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Entity;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Lesson;
use App\Models\Newsletter;
use App\Models\Node;
use App\Models\Preference;
use App\Models\Tenant;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserWishList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Regras especificas do restore: pai inativo (409), ordem no fim da lista e anexos da lesson.
 */
class RestoreRulesTest extends TestCase
{
    private function headers(): array
    {
        return ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];
    }

    private function restore(string $prefix, int $id)
    {
        return $this->actingAs($this->authenticatedUser())
            ->postJson("/api/{$prefix}/{$id}/restore", [], $this->headers());
    }

    /**
     * [url prefix, tabela, closure que cria o registro, closure que devolve o pai a ser deletado]
     */
    public static function parentCases(): array
    {
        return [
            'lesson -> node' => ['lessons', 'lessons', fn () => Lesson::factory()->create(), fn ($r) => $r->node],
            'node -> course' => ['nodes', 'nodes', fn () => Node::factory()->create(), fn ($r) => $r->course],
            'training -> entity' => ['trainings', 'trainings', fn () => Training::factory()->create(), fn ($r) => $r->entity],
            'achievement criteria -> achievement' => ['achievements-criteria', 'achievement_criteria', fn () => AchievementCriteria::factory()->create(), fn ($r) => $r->achievement],
            'exam question -> exam' => ['exam-questions', 'exam_questions', fn () => ExamQuestion::factory()->create(), fn ($r) => $r->exam],
            'exam attempt -> exam' => ['exam-attempts', 'exam_attempts', fn () => ExamAttempt::factory()->create(), fn ($r) => $r->exam],
            'user progress -> lesson' => ['users-progress', 'user_progress', fn () => UserProgress::factory()->create(), fn ($r) => $r->lesson],
            'user wish list -> course' => ['user-wish-lists', 'user_wish_lists', fn () => UserWishList::factory()->create(), fn ($r) => $r->course],
            'customer -> tenant' => ['customers', 'customers', fn () => Customer::factory()->create(), fn ($r) => $r->tenant],
            'newsletter -> user' => ['newsletters', 'newsletters', fn () => Newsletter::factory()->create(), fn ($r) => $r->user],
            'trail -> creator' => ['trails', 'trails', fn () => Trail::factory()->create(), fn ($r) => $r->creator],
            'preference -> user' => ['preferences', 'preferences', fn () => Preference::factory()->create(), fn ($r) => $r->user],
            'course -> dependency' => ['courses', 'courses', fn () => Course::factory()->create(['course_dependency_id' => Course::factory()->create()->id]), fn ($r) => $r->dependency],
            'course -> training' => ['courses', 'courses', fn () => Course::factory()->create(), fn ($r) => $r->training],
        ];
    }

    #[Test]
    #[DataProvider('parentCases')]
    public function it_returns_409_and_keeps_the_record_deleted_when_the_parent_is_deleted(string $prefix, string $table, \Closure $make, \Closure $parentOf): void
    {
        $record = $make();
        $parent = $parentOf($record);
        $this->assertNotNull($parent, 'a factory deve criar o pai do registro');

        $record->delete();
        $parent->delete();

        $this->restore($prefix, $record->id)->assertStatus(409);

        $this->assertSoftDeleted($table, ['id' => $record->id]);
    }

    #[Test]
    public function it_returns_409_when_restoring_an_exam_whose_course_is_deleted(): void
    {
        $course = Course::factory()->create();
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null]);
        $exam->delete();
        $course->delete();

        $this->restore('exams', $exam->id)->assertStatus(409);

        $this->assertSoftDeleted('exams', ['id' => $exam->id]);
    }

    #[Test]
    public function it_returns_409_when_restoring_an_exam_whose_node_is_deleted(): void
    {
        $node = Node::factory()->create();
        $exam = Exam::factory()->create(['course_id' => null, 'node_id' => $node->id]);
        $exam->delete();
        $node->delete();

        $this->restore('exams', $exam->id)->assertStatus(409);

        $this->assertSoftDeleted('exams', ['id' => $exam->id]);
    }

    #[Test]
    public function it_returns_409_when_restoring_a_user_whose_tenant_is_deleted(): void
    {
        $tenant = Tenant::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => null]);
        $user->delete();
        $tenant->delete();

        $this->restore('users', $user->id)->assertStatus(409);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    #[Test]
    public function it_returns_409_when_restoring_a_preference_whose_entity_is_deleted(): void
    {
        $entity = Entity::factory()->create();
        $preference = Preference::factory()->create(['entity_id' => $entity->id]);
        $preference->delete();
        $entity->delete();

        $this->restore('preferences', $preference->id)->assertStatus(409);

        $this->assertSoftDeleted('preferences', ['id' => $preference->id]);
    }

    #[Test]
    public function it_returns_409_when_restoring_a_user_whose_customer_is_deleted(): void
    {
        $customer = Customer::factory()->create();
        $user = User::factory()->create(['customer_id' => $customer->id, 'tenant_id' => $customer->tenant_id]);
        $user->delete();
        $customer->delete();

        $this->restore('users', $user->id)->assertStatus(409);

        $this->assertSoftDeleted('users', ['id' => $user->id]);
    }

    #[Test]
    public function it_shows_an_active_lesson_whose_node_is_deleted_without_erroring(): void
    {
        $lesson = Lesson::factory()->create();
        $lesson->node->delete();

        $this->actingAs($this->authenticatedUser())
            ->getJson("/api/lessons/{$lesson->id}", $this->headers())
            ->assertStatus(200)
            ->assertJsonPath('data.id', $lesson->id)
            ->assertJsonPath('data.node', null);
    }

    #[Test]
    public function it_updates_an_active_node_whose_course_is_deleted_for_the_instructor(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $course->delete();

        $this->actingAs($trainer)
            ->patchJson("/api/nodes/{$node->id}", ['name' => 'Novo nome'], $this->headers())
            ->assertStatus(200)
            ->assertJsonPath('data.name', 'Novo nome');
    }

    #[Test]
    public function it_returns_409_not_500_for_the_instructor_restoring_a_lesson_whose_node_is_deleted(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $course = Course::factory()->create(['instructor_id' => $trainer->id]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);
        $lesson->delete();
        $node->delete();

        $this->actingAs($trainer)
            ->postJson("/api/lessons/{$lesson->id}/restore", [], $this->headers())
            ->assertStatus(409);
    }

    #[Test]
    public function it_denies_a_trainer_that_is_not_the_instructor_from_restoring_a_lesson_with_deleted_node(): void
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $lesson = Lesson::factory()->create();
        $lesson->delete();
        $lesson->node->delete();

        $this->actingAs($trainer)
            ->postJson("/api/lessons/{$lesson->id}/restore", [], $this->headers())
            ->assertStatus(403);
    }

    #[Test]
    public function it_restores_a_lesson_at_the_end_of_the_node_list(): void
    {
        $node = Node::factory()->create();
        $first = Lesson::factory()->create(['node_id' => $node->id, 'order' => 1]);
        $second = Lesson::factory()->create(['node_id' => $node->id, 'order' => 2]);
        $third = Lesson::factory()->create(['node_id' => $node->id, 'order' => 3]);

        // simula o delete da lesson do meio: soft delete + fechamento da ordem das seguintes
        $second->delete();
        Lesson::where('node_id', $node->id)->where('order', '>', 2)->decrement('order');

        $this->restore('lessons', $second->id)
            ->assertStatus(200)
            ->assertJsonPath('data.id', $second->id);

        $this->assertSame(1, $first->fresh()->order);
        $this->assertSame(2, $third->fresh()->order);
        $this->assertSame(3, $second->fresh()->order);
    }

    #[Test]
    public function it_restores_the_attachments_deleted_with_the_lesson(): void
    {
        $lesson = Lesson::factory()->create();
        $attachment = $lesson->attachments()->create(['name' => 'file.pdf', 'file_path' => 'lessons/1/file.pdf']);

        $lesson->attachments()->delete();
        $lesson->delete();
        $this->assertSoftDeleted('lesson_attachments', ['id' => $attachment->id]);

        $response = $this->restore('lessons', $lesson->id)->assertStatus(200);

        $this->assertNotSoftDeleted('lesson_attachments', ['id' => $attachment->id]);
        $response->assertJsonCount(1, 'data.attachments');
    }

    #[Test]
    public function it_restores_a_node_at_the_end_of_the_course_list(): void
    {
        $course = Course::factory()->create();
        $first = Node::factory()->create(['course_id' => $course->id, 'order' => 1]);
        $second = Node::factory()->create(['course_id' => $course->id, 'order' => 2]);
        $third = Node::factory()->create(['course_id' => $course->id, 'order' => 3]);

        $second->delete();
        Node::where('course_id', $course->id)->where('order', '>', 2)->decrement('order');

        $this->restore('nodes', $second->id)
            ->assertStatus(200)
            ->assertJsonPath('data.id', $second->id);

        $this->assertSame(1, $first->fresh()->order);
        $this->assertSame(2, $third->fresh()->order);
        $this->assertSame(3, $second->fresh()->order);
    }

    #[Test]
    public function it_restores_a_node_keeping_its_lessons_that_were_never_deleted(): void
    {
        $node = Node::factory()->create();
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);
        $node->delete();

        $this->restore('nodes', $node->id)->assertStatus(200);

        $this->assertNotSoftDeleted('lessons', ['id' => $lesson->id]);
    }

    #[Test]
    public function it_restores_a_tenant_keeping_its_media_paths(): void
    {
        $tenant = Tenant::factory()->create(['logo' => 'tenants/1/logo.png', 'icon' => 'tenants/1/icon.png']);
        $tenant->delete();

        $this->restore('tenants', $tenant->id)->assertStatus(200);

        $this->assertSame('tenants/1/logo.png', $tenant->fresh()->logo);
        $this->assertSame('tenants/1/icon.png', $tenant->fresh()->icon);
    }

    #[Test]
    public function it_restores_an_entity_and_an_achievement_without_parent_checks(): void
    {
        $entity = Entity::factory()->create();
        $achievement = Achievement::factory()->create();
        $entity->delete();
        $achievement->delete();

        $this->restore('entities', $entity->id)->assertStatus(200);
        $this->restore('achievements', $achievement->id)->assertStatus(200);
    }
}
