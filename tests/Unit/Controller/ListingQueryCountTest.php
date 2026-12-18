<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Models\Activity;
use App\Models\Certificate;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Entity;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\Group;
use App\Models\Lesson;
use App\Models\Newsletter;
use App\Models\Nfse;
use App\Models\Node;
use App\Models\Payment;
use App\Models\Preference;
use App\Models\Subscription;
use App\Models\Tenant;
use App\Models\Trail;
use App\Models\Training;
use App\Models\User;
use App\Models\UserProgress;
use App\Models\UserWishList;
use Illuminate\Database\LazyLoadingViolationException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MakesGlobalUsers;
use Tests\TestCase;

/**
 * Regressão de N+1: cada listagem deve executar sempre o mesmo número de
 * consultas, não importa quantos itens a página tenha.
 *
 * Para cada listagem: cria poucos itens, mede as queries, cria mais itens,
 * mede de novo e exige que o total seja idêntico. Como o AppServiceProvider
 * liga Model::preventLazyLoading(), um Resource que acessar relação não
 * carregada também falha aqui com LazyLoadingViolationException.
 */
class ListingQueryCountTest extends TestCase
{
    use MakesGlobalUsers;

    private const HEADERS = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];
    private const FEW = 3;
    private const MORE = 6; // FEW + MORE = 9, abaixo do perPage padrão (10)

    /**
     * Cada entrada: URL da listagem => closure que cria $n registros.
     * A closure recebe o usuário autenticado para as listagens escopadas por dono.
     */
    public static function listings(): array
    {
        return [
            'achievements'          => ['/api/achievements/list', fn (int $n, User $u) => Achievement::factory()->count($n)->create()],
            'achievements-criteria' => ['/api/achievements-criteria/list', fn (int $n, User $u) => AchievementCriteria::factory()->count($n)->create()],
            'activities'            => ['/api/activities/list', fn (int $n, User $u) => Activity::factory()->count($n)->create([
                // ActivityService::list filtra pelo tipo de dispositivo de quem chama; o cliente de teste cai em "system".
                'device_type' => 'system',
                'exam_attempt_id' => fn () => ExamAttempt::factory()->create(['user_id' => $u->id])->id,
                'user_progress_id' => fn () => UserProgress::factory()->create(['user_id' => $u->id])->id,
            ])],
            'certificates'          => ['/api/certificate/list', fn (int $n, User $u) => Certificate::factory()->count($n)->create(['user_id' => $u->id])],
            'courses'               => ['/api/courses/list', fn (int $n, User $u) => Course::factory()->count($n)->create()],
            'public courses'        => ['/api/public/courses/list', fn (int $n, User $u) => Course::factory()->count($n)->create([
                'instructor_id' => User::factory()->create(['tenant_id' => Tenant::where('is_default', true)->value('id') ?? Tenant::factory()->create(['is_default' => true])->id])->id,
            ])],
            'customers'             => ['/api/customers/list', fn (int $n, User $u) => Customer::factory()->count($n)->create()],
            'entities'              => ['/api/entities/list', fn (int $n, User $u) => Entity::factory()->count($n)->create()],
            'public entities'       => ['/api/public/entities/list', fn (int $n, User $u) => Entity::factory()->count($n)->create()],
            'exam-attempts'         => ['/api/exam-attempts/list', fn (int $n, User $u) => ExamAttempt::factory()->count($n)->create(['user_id' => $u->id])],
            'exam-questions'        => ['/api/exam-questions/list', fn (int $n, User $u) => ExamQuestion::factory()->count($n)->create()],
            'exams'                 => ['/api/exams/list', fn (int $n, User $u) => Exam::factory()->count($n)->create()],
            'groups'                => ['/api/groups/list', fn (int $n, User $u) => Group::factory()->count($n)->create()],
            'lessons'               => ['/api/lessons/list', fn (int $n, User $u) => Lesson::factory()->count($n)->create()],
            'newsletters'           => ['/api/newsletters/list', fn (int $n, User $u) => Newsletter::factory()->count($n)->create()],
            'nodes'                 => ['/api/nodes/list', fn (int $n, User $u) => Node::factory()->count($n)->create()],
            'payments'              => ['/api/payments/list', fn (int $n, User $u) => Payment::factory()->count($n)->create(['user_id' => $u->id])],
            'preferences'           => ['/api/preferences/list', fn (int $n, User $u) => Preference::factory()->count($n)->create(['user_id' => $u->id])],
            'subscriptions'         => ['/api/subscriptions/list', fn (int $n, User $u) => Subscription::factory()->count($n)->create(['subscriber_id' => $u->id])],
            'tenants'               => ['/api/tenants/list', fn (int $n, User $u) => Tenant::factory()->count($n)->create()],
            'trails'                => ['/api/trails/list', fn (int $n, User $u) => Trail::factory()->count($n)->create()],
            'public trails'         => ['/api/trails/public-list', fn (int $n, User $u) => Trail::factory()->count($n)->create()],
            'trainings'             => ['/api/trainings/list', fn (int $n, User $u) => Training::factory()->count($n)->create()],
            'user-wish-lists'       => ['/api/user-wish-lists/list', fn (int $n, User $u) => UserWishList::factory()->count($n)->create(['user_id' => $u->id])],
            'users-progress'        => ['/api/users-progress/list', fn (int $n, User $u) => UserProgress::factory()->count($n)->create(['user_id' => $u->id])],
            'users'                 => ['/api/users/list', fn (int $n, User $u) => User::factory()->count($n)->create()],
        ];
    }

    /**
     * Cria os registros e dá um papel a todo usuário que as factories criaram sem papel:
     * em produção todo usuário tem um, e a UserPolicy assume isso ao comparar hierarquias.
     */
    private function seedListing(callable $seed, int $amount, User $user): void
    {
        $seed($amount, $user);

        $student = \Spatie\Permission\Models\Role::firstOrCreate(['name' => RoleNames::STUDENT->value, 'guard_name' => 'api']);
        User::doesntHave('roles')->each(fn (User $withoutRole) => $withoutRole->roles()->attach($student));
    }

    /**
     * Roles aceitas pelo middleware role: de cada rota (routes/api.php).
     * Rota que não aparece aqui aceita todas as roles. Se a rota mudar, atualize esta lista:
     * uma role listada aqui que receba 401/403 faz o teste falhar.
     */
    private const ROLES_BY_URL = [
        '/api/achievements-criteria/list' => [RoleNames::DEVELOPER, RoleNames::ADMIN],
        '/api/customers/list'             => [RoleNames::DIRECTOR, RoleNames::DEVELOPER, RoleNames::ADMIN],
        '/api/exam-questions/list'        => [RoleNames::DEVELOPER, RoleNames::ADMIN, RoleNames::TRAINER],
        '/api/exams/list'                 => [RoleNames::ADMIN, RoleNames::DEVELOPER, RoleNames::TRAINER],
        '/api/groups/list'                => [RoleNames::DEVELOPER, RoleNames::ADMIN],
        '/api/tenants/list'               => [RoleNames::DEVELOPER, RoleNames::ADMIN],
        '/api/users/list'                 => [RoleNames::DEVELOPER, RoleNames::ADMIN, RoleNames::MANAGER, RoleNames::DIRECTOR, RoleNames::TRAINER],
    ];

    /** Cada listagem × cada role que a rota aceita (a role restringe o escopo e muda as queries). */
    public static function listingsByRole(): array
    {
        $cases = [];
        foreach (self::listings() as $name => [$url, $seed]) {
            foreach (self::ROLES_BY_URL[$url] ?? RoleNames::cases() as $role) {
                $cases["$name / {$role->value}"] = [$url, $seed, $role->value];
            }
        }

        return $cases;
    }

    /** @return string[] SQL de todas as queries executadas pela requisição */
    private function queriesFor(User $user, string $url): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();

        try {
            $response = $this->actingAs($user)->getJson($url, self::HEADERS);
        } finally {
            $queries = array_column(DB::getQueryLog(), 'query');
            DB::disableQueryLog();
        }

        $response->assertOk();

        return $queries;
    }

    #[Test]
    #[DataProvider('listings')]
    public function listing_query_count_does_not_grow_with_the_number_of_items(string $url, callable $seed): void
    {
        $user = $this->authenticatedUser();

        $this->seedListing($seed, self::FEW, $user);
        $this->queriesFor($user, $url); // aquece cache de permissões (queries só da 1ª request)
        $few = $this->queriesFor($user, $url);

        $this->seedListing($seed, self::MORE, $user);
        $many = $this->queriesFor($user, $url);

        $this->assertSame(
            count($few),
            count($many),
            sprintf(
                "N+1 em %s: %d queries com %d itens vs %d com %d itens.\nExtras:\n%s",
                $url,
                count($few),
                self::FEW,
                count($many),
                self::FEW + self::MORE,
                $this->repeatedQueries($few, $many)
            )
        );
    }

    /** Lista as queries cuja quantidade de execuções mudou entre as duas medições. */
    private function repeatedQueries(array $few, array $many): string
    {
        // Normaliza listas de ids (in (1, 2, 3)) para que a mesma query com ids diferentes conte como uma só.
        $normalize = fn (array $queries) => array_map(fn ($sql) => preg_replace('/in \([^)]*\)/', 'in (?)', $sql), $queries);
        $before = array_count_values($normalize($few));
        $after = array_count_values($normalize($many));
        $lines = [];

        foreach (array_keys($before + $after) as $sql) {
            $was = $before[$sql] ?? 0;
            $times = $after[$sql] ?? 0;
            if ($times !== $was) {
                $lines[] = sprintf('[%d -> %d] %s', $was, $times, $sql);
            }
        }

        return implode("\n", array_slice($lines, 0, 10));
    }

    #[Test]
    #[DataProvider('listingsByRole')]
    public function listing_query_count_does_not_grow_for_every_role(string $url, callable $seed, string $role): void
    {
        // Trainer nasce sem tenant (ver TestCase), mas as listagens de Course/Node/Lesson exigem um.
        $user = $this->authenticatedUser(
            $role,
            $role === RoleNames::TRAINER->value ? ['tenant_id' => Tenant::factory()->create()->id] : []
        );

        $this->seedListing($seed, self::FEW, $user);
        $this->queriesFor($user, $url); // aquece cache de permissões (queries só da 1ª request)
        $few = $this->queriesFor($user, $url);

        $this->seedListing($seed, self::MORE, $user);
        $many = $this->queriesFor($user, $url);

        $this->assertSame(
            count($few),
            count($many),
            sprintf(
                "N+1 em %s como %s: %d queries com %d itens vs %d com %d itens.\nExtras:\n%s",
                $url,
                $role,
                count($few),
                self::FEW,
                count($many),
                self::FEW + self::MORE,
                $this->repeatedQueries($few, $many)
            )
        );
    }

    #[Test]
    #[DataProvider('listings')]
    public function listing_returns_every_seeded_item(string $url, callable $seed): void
    {
        // Garante que o teste de contagem acima não é vazio: se a listagem
        // filtra por dono/tenant e não devolve os itens criados, a comparação
        // de queries não provaria nada.
        $user = $this->authenticatedUser();
        $this->seedListing($seed, self::FEW, $user);

        $response = $this->actingAs($user)->getJson($url, self::HEADERS)->assertOk();

        $this->assertGreaterThanOrEqual(self::FEW, count($response->json('data')));
    }

    #[Test]
    public function lazy_loading_is_prevented_in_the_test_environment(): void
    {
        $this->expectException(LazyLoadingViolationException::class);

        Course::factory()->count(2)->create();
        Course::all()->each(fn (Course $course) => $course->training);
    }
}
