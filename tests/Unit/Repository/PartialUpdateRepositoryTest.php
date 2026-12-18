<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\Achievement\AchievementCriteriaRepositoryDTO;
use App\DTO\Repository\Achievement\AchievementRepositoryDTO;
use App\DTO\Repository\CertificateRepositoryDTO;
use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\DTO\Repository\CustomerRepositoryDTO;
use App\DTO\Repository\EntityRepositoryDTO;
use App\DTO\Repository\Exam\ExamAttemptRepositoryDTO;
use App\DTO\Repository\Exam\ExamQuestionRepositoryDTO;
use App\DTO\Repository\Exam\ExamRepositoryDTO;
use App\DTO\Repository\Lesson\LessonRepositoryDTO;
use App\DTO\Repository\NewsletterRepositoryDTO;
use App\DTO\Repository\NodeRepositoryDTO;
use App\DTO\Repository\Preference\PreferenceRepositoryDTO;
use App\DTO\Repository\SubscriptionRepositoryDTO;
use App\DTO\Repository\TenantRepositoryDTO;
use App\DTO\Repository\Trail\TrailRepositoryDTO;
use App\DTO\Repository\TrainingRepositoryDTO;
use App\DTO\Repository\User\UserProgressRepositoryDTO;
use App\DTO\Repository\User\UserRepositoryDTO;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Models\Certificate;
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
use App\Enums\SubscriptionReasons;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use App\Models\UserProgress;
use App\Repositories\Implementation\Achievement\AchievementCriteriaRepository;
use App\Repositories\Implementation\Achievement\AchievementRepository;
use App\Repositories\Implementation\CertificateRepository;
use App\Repositories\Implementation\Course\CourseRepository;
use App\Repositories\Implementation\CustomerRepository;
use App\Repositories\Implementation\EntityRepository;
use App\Repositories\Implementation\Exam\ExamAttemptRepository;
use App\Repositories\Implementation\Exam\ExamQuestionRepository;
use App\Repositories\Implementation\Exam\ExamRepository;
use App\Repositories\Implementation\LessonRepository;
use App\Repositories\Implementation\NewsletterRepository;
use App\Repositories\Implementation\NodeRepository;
use App\Repositories\Implementation\PreferenceRepository;
use App\Repositories\Implementation\SubscriptionRepository;
use App\Repositories\Implementation\TenantRepository;
use App\Repositories\Implementation\TrailRepository;
use App\Repositories\Implementation\TrainingRepository;
use App\Repositories\Implementation\User\UserProgressRepository;
use App\Repositories\Implementation\User\UserRepository;
use Closure;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * update() dos repositories no PATCH: grava somente as colunas enviadas.
 * - coluna nullable enviada como null e limpa;
 * - false/0 sao gravados;
 * - o que nao foi enviado nao muda.
 */
class PartialUpdateRepositoryTest extends TestCase
{
    /** Valor esperado "qualquer um diferente do anterior" (ids criados dentro do cenario). */
    private const CHANGED = '@changed';

    /**
     * [repository, dto, fn() => model salvo, payload do PATCH, colunas que devem mudar => valor]
     */
    public static function scenarios(): array
    {
        return [
            'Course: limpa course_dependency_id' => [CourseRepository::class, CourseRepositoryDTO::class,
                fn () => Course::factory()->create(['course_dependency_id' => Course::factory()->create()->id]),
                ['course_dependency_id' => null], ['course_dependency_id' => null]],
            'Course: limpa certificate_validity_months' => [CourseRepository::class, CourseRepositoryDTO::class,
                fn () => Course::factory()->create(['certificate_validity_months' => 12]),
                ['certificate_validity_months' => null], ['certificate_validity_months' => null]],
            'Course: is_active=false' => [CourseRepository::class, CourseRepositoryDTO::class,
                fn () => Course::factory()->create(['is_active' => true]),
                ['is_active' => false], ['is_active' => false]],
            'Course: so o nome' => [CourseRepository::class, CourseRepositoryDTO::class,
                fn () => Course::factory()->create(['name' => 'Antigo']),
                ['name' => 'Novo'], ['name' => 'Novo']],

            'Tenant: atualiza domain' => [TenantRepository::class, TenantRepositoryDTO::class,
                fn () => Tenant::factory()->create(['domain' => 'antigo.example.com']),
                ['domain' => 'novo.example.com'], ['domain' => 'novo.example.com']],

            'Customer: limpa phone' => [CustomerRepository::class, CustomerRepositoryDTO::class,
                fn () => Customer::factory()->create(['phone' => '11999999999']),
                ['phone' => null], ['phone' => null]],
            'Certificate: limpa due_date' => [CertificateRepository::class, CertificateRepositoryDTO::class,
                fn () => Certificate::factory()->create(['due_date' => '2027-01-01 00:00:00']),
                ['due_date' => null], ['due_date' => null]],
            'ExamAttempt: limpa completed_at' => [ExamAttemptRepository::class, ExamAttemptRepositoryDTO::class,
                fn () => ExamAttempt::factory()->create(['completed_at' => '2026-01-01 00:00:00']),
                ['completed_at' => null], ['completed_at' => null]],
            'Preference: limpa extras' => [PreferenceRepository::class, PreferenceRepositoryDTO::class,
                fn () => Preference::factory()->create(['extras' => 'abc']),
                ['extras' => null], ['extras' => null]],
            'UserProgress: limpa progress_time' => [UserProgressRepository::class, UserProgressRepositoryDTO::class,
                fn () => UserProgress::factory()->create(['progress_time' => 30]),
                ['progress_time' => null], ['progress_time' => null]],
            'UserProgress: is_completed=false' => [UserProgressRepository::class, UserProgressRepositoryDTO::class,
                fn () => UserProgress::factory()->create(['is_completed' => true]),
                ['is_completed' => false], ['is_completed' => false]],

            'User: limpa phone' => [UserRepository::class, UserRepositoryDTO::class,
                fn () => User::factory()->create(['phone' => '11999999999']),
                ['phone' => null], ['phone' => null]],
            'User: is_contact_public=false' => [UserRepository::class, UserRepositoryDTO::class,
                fn () => User::factory()->create(['is_contact_public' => true]),
                ['is_contact_public' => false], ['is_contact_public' => false]],
            'User: so o nome' => [UserRepository::class, UserRepositoryDTO::class,
                fn () => User::factory()->create(['name' => 'Antigo']),
                ['name' => 'Novo'], ['name' => 'Novo']],

            'Achievement: limpa description' => [AchievementRepository::class, AchievementRepositoryDTO::class,
                fn () => Achievement::factory()->create(['description' => 'texto']),
                ['description' => null], ['description' => null]],
            'Achievement: is_active=false' => [AchievementRepository::class, AchievementRepositoryDTO::class,
                fn () => Achievement::factory()->create(['is_active' => true]),
                ['is_active' => false], ['is_active' => false]],
            'AchievementCriteria: troca o alvo de course para trail' => [AchievementCriteriaRepository::class, AchievementCriteriaRepositoryDTO::class,
                fn () => AchievementCriteria::factory()->create(['course_id' => Course::factory()->create()->id]),
                fn () => ['course_id' => null, 'trail_id' => Trail::factory()->create()->id],
                ['course_id' => null, 'trail_id' => self::CHANGED]],

            'Exam: is_active=false' => [ExamRepository::class, ExamRepositoryDTO::class,
                fn () => Exam::factory()->create(['is_active' => true]),
                ['is_active' => false], ['is_active' => false]],
            'ExamQuestion: so o score' => [ExamQuestionRepository::class, ExamQuestionRepositoryDTO::class,
                fn () => ExamQuestion::factory()->create(['score' => 5]),
                ['score' => 9], ['score' => 9]],
            'Subscription: so o reason' => [SubscriptionRepository::class, SubscriptionRepositoryDTO::class,
                fn () => Subscription::factory()->create(['reason' => SubscriptionReasons::COURSE_ENROLLMENT->value]),
                ['reason' => SubscriptionReasons::ADMIN_GLOBAL->value], ['reason' => SubscriptionReasons::ADMIN_GLOBAL->value]],
            'Trail: is_public=false' => [TrailRepository::class, TrailRepositoryDTO::class,
                fn () => Trail::factory()->create(['is_public' => true]),
                ['is_public' => false], ['is_public' => false]],
            'Training: so o nome' => [TrainingRepository::class, TrainingRepositoryDTO::class,
                fn () => Training::factory()->create(['name' => 'Antigo']),
                ['name' => 'Novo'], ['name' => 'Novo']],
            'Node: so a ordem' => [NodeRepository::class, NodeRepositoryDTO::class,
                fn () => Node::factory()->create(['order' => 1]),
                ['order' => 2], ['order' => 2]],
            'Lesson: so o nome' => [LessonRepository::class, LessonRepositoryDTO::class,
                fn () => Lesson::factory()->create(['name' => 'Antiga']),
                ['name' => 'Nova'], ['name' => 'Nova']],
        ];
    }

    /** Colunas atuais do registro no banco, sem updated_at. */
    private function row($model): array
    {
        $attributes = $model->fresh()->getAttributes();
        unset($attributes['updated_at']);
        return $attributes;
    }

    private function update(string $repository, string $dto, $model, array $payload): void
    {
        app()->make($repository)->update($dto::fromArray($payload), $model);
    }

    #[Test]
    #[DataProvider('scenarios')]
    public function it_changes_only_the_columns_that_were_sent(string $repository, string $dto, Closure $make, array|Closure $payload, array $expected)
    {
        $model = $make();
        $payload = $payload instanceof Closure ? $payload() : $payload;
        $before = $this->row($model);

        $this->update($repository, $dto, $model, $payload);

        $after = $this->row($model);
        $changed = array_keys(array_filter($after, fn ($value, $column) => $value !== $before[$column], ARRAY_FILTER_USE_BOTH));

        $this->assertEqualsCanonicalizing(array_keys($expected), $changed, 'Colunas alteradas diferentes das esperadas');

        foreach ($expected as $column => $value) {
            match (true) {
                $value === null => $this->assertNull($after[$column], "$column deveria ser null"),
                $value === self::CHANGED => $this->assertNotEquals($before[$column], $after[$column], "$column deveria mudar"),
                default => $this->assertEquals($value, $after[$column], "$column com valor inesperado"),
            };
        }
    }

    #[Test]
    #[DataProvider('scenarios')]
    public function it_changes_nothing_when_no_column_was_sent(string $repository, string $dto, Closure $make)
    {
        $model = $make();
        $before = $this->row($model);

        $this->update($repository, $dto, $model, []);

        $this->assertSame($before, $this->row($model));
    }
}
