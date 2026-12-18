<?php

namespace Tests\Unit\Repository;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\DTO\Repository\Lesson\LessonRepositoryDTO;
use App\DTO\Repository\NodeRepositoryDTO;
use App\Enums\ContentVisibility;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Implementation\Course\CourseRepository;
use App\Repositories\Implementation\LessonRepository;
use App\Repositories\Implementation\NodeRepository;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Escopo por tenant_id / customer_id do instrutor do curso nas listagens e nos shows
 * de Course, Node e Lesson (node -> course -> instructor, lesson -> node -> course -> instructor).
 *
 * Cenario:
 *   a1: instrutor do tenant A, customer A1
 *   a2: instrutor do tenant A, customer A2
 *   b:  instrutor do tenant B, customer B
 *   d:  instrutor do tenant default, sem customer
 */
class TenantCustomerScopeRepositoryTest extends TestCase
{
    private Tenant $defaultTenant;
    private Tenant $tenantA;
    private Tenant $tenantB;
    private Customer $customerA1;
    private Customer $customerA2;
    private Customer $customerB;

    /** @var array<string, array{instructor: User, course: Course, node: Node, lesson: Lesson}> */
    private array $chains = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultTenant = Tenant::factory()->create(['is_default' => true]);
        $this->tenantA = Tenant::factory()->create();
        $this->tenantB = Tenant::factory()->create();

        $this->customerA1 = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->customerA2 = Customer::factory()->create(['tenant_id' => $this->tenantA->id]);
        $this->customerB = Customer::factory()->create(['tenant_id' => $this->tenantB->id]);

        $this->chains['a1'] = $this->makeChain($this->tenantA, $this->customerA1);
        $this->chains['a2'] = $this->makeChain($this->tenantA, $this->customerA2);
        $this->chains['b'] = $this->makeChain($this->tenantB, $this->customerB);
        $this->chains['d'] = $this->makeChain($this->defaultTenant, null);
    }

    public static function entities(): array
    {
        return [
            'course' => ['course'],
            'node' => ['node'],
            'lesson' => ['lesson'],
        ];
    }

    // ---------------------------------------------------------------- list

    #[Test]
    #[DataProvider('entities')]
    public function list_without_scope_returns_everything(string $entity): void
    {
        $this->assertSame($this->expected($entity, ['a1', 'a2', 'b', 'd']), $this->listIds($entity, []));
    }

    #[Test]
    #[DataProvider('entities')]
    public function list_filters_by_a_single_tenant(string $entity): void
    {
        $ids = $this->listIds($entity, ['tenant_id' => $this->tenantA->id]);

        $this->assertSame($this->expected($entity, ['a1', 'a2']), $ids);
    }

    #[Test]
    #[DataProvider('entities')]
    public function list_filters_by_an_array_of_tenants(string $entity): void
    {
        $ids = $this->listIds($entity, ['tenant_id' => [$this->tenantA->id, $this->defaultTenant->id]]);

        $this->assertSame($this->expected($entity, ['a1', 'a2', 'd']), $ids);
    }

    #[Test]
    #[DataProvider('entities')]
    public function list_filters_by_a_single_customer(string $entity): void
    {
        $ids = $this->listIds($entity, ['customer_id' => $this->customerA1->id]);

        $this->assertSame($this->expected($entity, ['a1']), $ids);
    }

    #[Test]
    #[DataProvider('entities')]
    public function list_filters_by_an_array_of_customers(string $entity): void
    {
        $ids = $this->listIds($entity, ['customer_id' => [$this->customerA1->id, $this->customerB->id]]);

        $this->assertSame($this->expected($entity, ['a1', 'b']), $ids);
    }

    #[Test]
    #[DataProvider('entities')]
    public function list_customer_filter_does_not_use_the_tenant_value(string $entity): void
    {
        // O id do customer nao pode ser comparado com o id do tenant (regressao do copia-e-cola).
        $ids = $this->listIds($entity, [
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA2->id,
        ]);

        $this->assertSame($this->expected($entity, ['a2']), $ids);
    }

    #[Test]
    #[DataProvider('entities')]
    public function list_returns_nothing_when_tenant_and_customer_do_not_match(string $entity): void
    {
        $ids = $this->listIds($entity, [
            'tenant_id' => $this->tenantB->id,
            'customer_id' => $this->customerA1->id,
        ]);

        $this->assertSame([], $ids);
    }

    #[Test]
    #[DataProvider('entities')]
    public function list_keeps_items_whose_instructor_was_soft_deleted(string $entity): void
    {
        $this->chains['a1']['instructor']->delete();

        $ids = $this->listIds($entity, ['tenant_id' => $this->tenantA->id]);

        $this->assertSame($this->expected($entity, ['a1', 'a2']), $ids);
    }

    #[Test]
    #[DataProvider('entities')]
    public function list_scope_can_be_combined_with_other_filters(string $entity): void
    {
        $filters = match ($entity) {
            'course' => ['name' => $this->chains['a2']['course']->name],
            'node' => ['name' => $this->chains['a2']['node']->name],
            'lesson' => ['name' => $this->chains['a2']['lesson']->name],
        };

        $ids = $this->listIds($entity, $filters + ['tenant_id' => $this->tenantA->id]);
        $this->assertSame($this->expected($entity, ['a2']), $ids);

        $ids = $this->listIds($entity, $filters + ['tenant_id' => $this->tenantB->id]);
        $this->assertSame([], $ids);
    }

    // ---------------------------------------------------------------- show

    #[Test]
    #[DataProvider('entities')]
    public function show_without_scope_finds_any_record(string $entity): void
    {
        $record = $this->show($entity, [], $this->chains['b'][$entity]->id);

        $this->assertSame($this->chains['b'][$entity]->id, $record->id);
    }

    #[Test]
    #[DataProvider('entities')]
    public function show_finds_record_inside_the_tenant(string $entity): void
    {
        $record = $this->show($entity, ['tenant_id' => $this->tenantA->id], $this->chains['a1'][$entity]->id);

        $this->assertSame($this->chains['a1'][$entity]->id, $record->id);
    }

    #[Test]
    #[DataProvider('entities')]
    public function show_finds_record_of_the_default_tenant_when_it_is_in_the_array(string $entity): void
    {
        $filters = ['tenant_id' => [$this->tenantA->id, $this->defaultTenant->id]];

        $record = $this->show($entity, $filters, $this->chains['d'][$entity]->id);

        $this->assertSame($this->chains['d'][$entity]->id, $record->id);
    }

    #[Test]
    #[DataProvider('entities')]
    public function show_hides_record_of_another_tenant(string $entity): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->show($entity, ['tenant_id' => $this->tenantA->id], $this->chains['b'][$entity]->id);
    }

    #[Test]
    #[DataProvider('entities')]
    public function show_hides_record_of_the_default_tenant_when_it_is_not_in_the_filter(string $entity): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->show($entity, ['tenant_id' => $this->tenantA->id], $this->chains['d'][$entity]->id);
    }

    #[Test]
    #[DataProvider('entities')]
    public function show_finds_record_inside_the_customer(string $entity): void
    {
        $record = $this->show($entity, ['customer_id' => $this->customerA1->id], $this->chains['a1'][$entity]->id);

        $this->assertSame($this->chains['a1'][$entity]->id, $record->id);
    }

    #[Test]
    #[DataProvider('entities')]
    public function show_hides_record_of_another_customer_of_the_same_tenant(string $entity): void
    {
        $this->expectException(ModelNotFoundException::class);

        $this->show($entity, [
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA1->id,
        ], $this->chains['a2'][$entity]->id);
    }

    #[Test]
    #[DataProvider('entities')]
    public function show_customer_filter_does_not_use_the_tenant_value(string $entity): void
    {
        $record = $this->show($entity, [
            'tenant_id' => $this->tenantA->id,
            'customer_id' => $this->customerA2->id,
        ], $this->chains['a2'][$entity]->id);

        $this->assertSame($this->chains['a2'][$entity]->id, $record->id);
    }

    #[Test]
    #[DataProvider('entities')]
    public function show_accepts_an_array_of_customers(string $entity): void
    {
        $filters = ['customer_id' => [$this->customerA1->id, $this->customerB->id]];

        $this->assertSame(
            $this->chains['b'][$entity]->id,
            $this->show($entity, $filters, $this->chains['b'][$entity]->id)->id
        );

        $this->expectException(ModelNotFoundException::class);
        $this->show($entity, $filters, $this->chains['a2'][$entity]->id);
    }

    // ------------------------------------------- regra de visibilidade por perfil

    public static function visibilityCases(): array
    {
        // quem consulta: [tenant, customer, alcance, o que enxerga]
        $viewers = [
            'outside default with customer' => ['a', 'a1', ContentVisibility::OWN_CUSTOMER, ['a0', 'a1', 'd']],
            'outside default without customer' => ['a', null, ContentVisibility::OWN_CUSTOMER, ['a0', 'd']],
            'outside default director' => ['a', null, ContentVisibility::WHOLE_TENANT, ['a0', 'a1', 'a2', 'd']],
            'default with customer' => ['default', 'dc', ContentVisibility::OWN_CUSTOMER, ['d', 'dc']],
            'default without customer' => ['default', null, ContentVisibility::OWN_CUSTOMER, ['d']],
            'default director' => ['default', null, ContentVisibility::WHOLE_TENANT, ['d', 'dc']],
        ];

        $cases = [];
        foreach (['course', 'node', 'lesson'] as $entity) {
            foreach ($viewers as $name => $viewer) {
                $cases["$entity, $name"] = [$entity, ...$viewer];
            }
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('visibilityCases')]
    public function viewer_sees_only_the_content_allowed_by_the_rule(
        string $entity,
        string $tenant,
        ?string $customer,
        ContentVisibility $visibility,
        array $visible
    ): void {
        $this->makeCustomerlessAndDefaultCustomerChains();

        $this->assertVisible($entity, $visible, [
            'tenant_id' => $tenant === 'a' ? $this->tenantA->id : $this->defaultTenant->id,
            'customer_id' => match ($customer) {
                'a1' => $this->customerA1->id,
                'dc' => $this->chains['dc']['instructor']->customer_id,
                null => null,
            },
            'content_visibility' => $visibility->value,
        ]);
    }

    #[Test]
    #[DataProvider('entities')]
    public function viewer_without_tenant_id_never_matches_instructors_without_tenant(string $entity): void
    {
        $this->chains['orphan'] = $this->makeChain($this->tenantA, null);
        $this->chains['orphan']['instructor']->update(['tenant_id' => null]);

        $this->assertVisible($entity, ['d'], ['content_visibility' => ContentVisibility::OWN_CUSTOMER->value]);
    }
    // ------------------------------------------------------------- helpers

    /** a0: tenant A sem customer; dc: tenant default com customer */
    private function makeCustomerlessAndDefaultCustomerChains(): void
    {
        $this->chains['a0'] = $this->makeChain($this->tenantA, null);
        $this->chains['dc'] = $this->makeChain(
            $this->defaultTenant,
            Customer::factory()->create(['tenant_id' => $this->defaultTenant->id])
        );
    }

    /** confere a listagem e o show (inclusive o 404 do que fica de fora) */
    private function assertVisible(string $entity, array $keys, array $filters): void
    {
        $this->assertSame($this->expected($entity, $keys), $this->listIds($entity, $filters));

        foreach ($this->chains as $key => $chain) {
            try {
                $this->show($entity, $filters, $chain[$entity]->id);
                $this->assertContains($key, $keys, "show nao deveria encontrar '$key'");
            } catch (ModelNotFoundException) {
                $this->assertNotContains($key, $keys, "show deveria encontrar '$key'");
            }
        }
    }

    private function makeChain(Tenant $tenant, ?Customer $customer): array
    {
        $instructor = User::factory()->withRole(RoleNames::TRAINER->value)->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer?->id,
        ]);
        $course = Course::factory()->create(['instructor_id' => $instructor->id]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        return compact('instructor', 'course', 'node', 'lesson');
    }

    /** ids esperados (ordenados) da entidade para as chaves de cenario informadas */
    private function expected(string $entity, array $keys): array
    {
        return collect($keys)
            ->map(fn (string $key) => $this->chains[$key][$entity]->id)
            ->sort()
            ->values()
            ->all();
    }

    private function listIds(string $entity, array $filters): array
    {
        $filters += ['perPage' => 'all'];

        $result = match ($entity) {
            'course' => app(CourseRepository::class)->getCourses(CourseRepositoryDTO::fromArray($filters)),
            'node' => app(NodeRepository::class)->getNodes(NodeRepositoryDTO::fromArray($filters)),
            'lesson' => app(LessonRepository::class)->getLessons(LessonRepositoryDTO::fromArray($filters)),
        };

        return $result->pluck('id')->sort()->values()->all();
    }

    private function show(string $entity, array $filters, int $id): Course|Node|Lesson
    {
        return match ($entity) {
            'course' => app(CourseRepository::class)->showCourseById(CourseRepositoryDTO::fromArray($filters), $id),
            'node' => app(NodeRepository::class)->showNodeById(NodeRepositoryDTO::fromArray($filters), $id),
            'lesson' => app(LessonRepository::class)->showLessonById(LessonRepositoryDTO::fromArray($filters), $id),
        };
    }
}
