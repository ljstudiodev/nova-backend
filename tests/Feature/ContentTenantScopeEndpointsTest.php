<?php

namespace Tests\Feature;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Customer;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Escopo de tenant/customer nos GETs de Course, Node e Lesson, de ponta a ponta.
 * O tenant e o customer do conteudo sao os do instrutor do curso.
 */
class ContentTenantScopeEndpointsTest extends TestCase
{
    private const HEADERS = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];

    private Tenant $defaultTenant;
    private Tenant $tenant;
    private Customer $customer;

    /** @var array<string, array{courses: int, nodes: int, lessons: int}> */
    private array $content = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultTenant = Tenant::factory()->create(['is_default' => true]);
        $this->tenant = Tenant::factory()->create();
        $this->customer = Customer::factory()->create(['tenant_id' => $this->tenant->id]);

        $this->content = [
            'own customer' => $this->makeContent($this->tenant, $this->customer),
            'other customer' => $this->makeContent($this->tenant, Customer::factory()->create(['tenant_id' => $this->tenant->id])),
            'own tenant' => $this->makeContent($this->tenant),
            'default' => $this->makeContent($this->defaultTenant),
            'default customer' => $this->makeContent($this->defaultTenant, Customer::factory()->create(['tenant_id' => $this->defaultTenant->id])),
            'third tenant' => $this->makeContent(Tenant::factory()->create()),
        ];
    }

    public static function scopes(): array
    {
        // quem consulta: [role, com customer, o que enxerga]
        $own = ['own customer', 'own tenant', 'default'];
        $viewers = [
            'student with customer' => [RoleNames::STUDENT, true, $own],
            'student without customer' => [RoleNames::STUDENT, false, ['own tenant', 'default']],
            'trainer with customer' => [RoleNames::TRAINER, true, $own],
            'trainer without customer' => [RoleNames::TRAINER, false, ['own tenant', 'default']],
            'manager' => [RoleNames::MANAGER, true, $own],
            'director' => [RoleNames::DIRECTOR, false, ['own customer', 'other customer', 'own tenant', 'default']],
        ];

        $cases = [];
        foreach (['courses', 'nodes', 'lessons'] as $resource) {
            foreach ($viewers as $name => $viewer) {
                $cases["$resource, $name"] = [$resource, ...$viewer];
            }
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('scopes')]
    public function list_and_show_only_return_the_content_of_the_instructor_scope(string $resource, RoleNames $role, bool $withCustomer, array $visible): void
    {
        $user = User::factory()->withRole($role->value)->create([
            'tenant_id' => $this->tenant->id,
            'customer_id' => $withCustomer ? $this->customer->id : null,
        ]);

        // Matriculado em tudo (o detalhe de node/lesson exige matricula). Director e Manager dependem de alguem
        // do proprio tenant/customer matriculado, e o proprio usuario cumpre isso: so o escopo diferencia os casos
        $user->courses()->attach(array_column($this->content, 'courses'));

        $listed = $this->actingAs($user)
            ->getJson("/api/$resource/list?perPage=all", self::HEADERS)
            ->assertSuccessful()
            ->json('data.*.id');

        $this->assertEqualsCanonicalizing(
            array_map(fn (string $key) => $this->content[$key][$resource], $visible),
            $listed
        );

        foreach ($this->content as $key => $ids) {
            $status = $this->actingAs($user)->getJson("/api/$resource/{$ids[$resource]}", self::HEADERS)->status();

            $this->assertSame(in_array($key, $visible, true) ? 200 : 404, $status, "show of '$key'");
        }
    }

    /** @return array{courses: int, nodes: int, lessons: int} */
    private function makeContent(Tenant $tenant, ?Customer $customer = null): array
    {
        $instructor = User::factory()->withRole(RoleNames::TRAINER->value)->create([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer?->id,
        ]);
        $course = Course::factory()->create(['instructor_id' => $instructor->id, 'is_active' => true]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        return ['courses' => $course->id, 'nodes' => $node->id, 'lessons' => $lesson->id];
    }
}
