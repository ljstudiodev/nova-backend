<?php

namespace Tests\Feature\Restore;

use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Models\Certificate;
use App\Models\Customer;
use App\Models\Entity;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Group;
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
 * Restore de todos os recursos com soft delete (o Course tem testes proprios).
 * Usa o banco real e a pilha completa (rota -> request -> controller -> service -> repository).
 */
class RestoreEndpointsTest extends TestCase
{
    /**
     * [url prefix, closure que cria o registro, tabela]
     */
    public static function resources(): array
    {
        return [
            'achievements' => ['achievements', fn () => Achievement::factory()->create(), 'achievements'],
            'achievements-criteria' => ['achievements-criteria', fn () => AchievementCriteria::factory()->create(), 'achievement_criteria'],
            'certificate' => ['certificate', fn () => Certificate::factory()->create(), 'certificates'],
            'customers' => ['customers', fn () => Customer::factory()->create(), 'customers'],
            'entities' => ['entities', fn () => Entity::factory()->create(), 'entities'],
            'exams' => ['exams', fn () => Exam::factory()->create(), 'exams'],
            'exam-attempts' => ['exam-attempts', fn () => ExamAttempt::factory()->create(), 'exam_attempts'],
            'exam-questions' => ['exam-questions', fn () => ExamQuestion::factory()->create(), 'exam_questions'],
            'groups' => ['groups', fn () => Group::factory()->create(), 'groups'],
            'lessons' => ['lessons', fn () => Lesson::factory()->create(), 'lessons'],
            'newsletters' => ['newsletters', fn () => Newsletter::factory()->create(), 'newsletters'],
            'nodes' => ['nodes', fn () => Node::factory()->create(), 'nodes'],
            'preferences' => ['preferences', fn () => Preference::factory()->create(), 'preferences'],
            'tenants' => ['tenants', fn () => Tenant::factory()->create(), 'tenants'],
            'trails' => ['trails', fn () => Trail::factory()->create(), 'trails'],
            'trainings' => ['trainings', fn () => Training::factory()->create(), 'trainings'],
            'users' => ['users', fn () => User::factory()->create(), 'users'],
            'users-progress' => ['users-progress', fn () => UserProgress::factory()->create(), 'user_progress'],
            'user-wish-lists' => ['user-wish-lists', fn () => UserWishList::factory()->create(), 'user_wish_lists'],
        ];
    }

    private function headers(): array
    {
        return ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];
    }

    #[Test]
    #[DataProvider('resources')]
    public function it_restores_a_deleted_record_and_returns_200_with_it(string $prefix, \Closure $make, string $table): void
    {
        $record = $make();
        $record->delete();
        $this->assertSoftDeleted($table, ['id' => $record->id]);

        $response = $this->actingAs($this->authenticatedUser())
            ->postJson("/api/{$prefix}/{$record->id}/restore", [], $this->headers());

        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $record->id);
        $this->assertNotSoftDeleted($table, ['id' => $record->id]);
    }

    #[Test]
    #[DataProvider('resources')]
    public function it_returns_409_when_restoring_a_record_that_is_not_deleted(string $prefix, \Closure $make, string $table): void
    {
        $record = $make();

        $this->actingAs($this->authenticatedUser())
            ->postJson("/api/{$prefix}/{$record->id}/restore", [], $this->headers())
            ->assertStatus(409);

        $this->assertNotSoftDeleted($table, ['id' => $record->id]);
    }

    #[Test]
    #[DataProvider('resources')]
    public function it_returns_404_when_restoring_an_unknown_record(string $prefix, \Closure $make, string $table): void
    {
        $this->actingAs($this->authenticatedUser())
            ->postJson("/api/{$prefix}/999999/restore", [], $this->headers())
            ->assertStatus(404);
    }

    #[Test]
    #[DataProvider('resources')]
    public function it_returns_401_when_restoring_without_authentication(string $prefix, \Closure $make, string $table): void
    {
        $this->postJson("/api/{$prefix}/1/restore", [], ['Accept' => 'application/json'])
            ->assertStatus(401);
    }
}
