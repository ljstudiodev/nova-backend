<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Rotas publicas de curso: sem usuario, somente o conteudo global
 * (instrutor do tenant default sem customer).
 */
class PublicCourseGlobalScopeTest extends TestCase
{
    private const HEADERS = ['Accept' => 'application/json'];

    private Tenant $defaultTenant;

    /** @var array<string, Course> */
    private array $courses = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->defaultTenant = Tenant::factory()->create(['is_default' => true]);
        $other = Tenant::factory()->create();

        $this->courses = [
            'global' => $this->makeCourse($this->defaultTenant),
            'default customer' => $this->makeCourse($this->defaultTenant, Customer::factory()->create(['tenant_id' => $this->defaultTenant->id])),
            'other tenant' => $this->makeCourse($other),
            'other customer' => $this->makeCourse($other, Customer::factory()->create(['tenant_id' => $other->id])),
        ];
    }

    #[Test]
    public function public_list_returns_only_global_courses(): void
    {
        $ids = $this->getJson('/api/public/courses/list', self::HEADERS)->assertOk()->json('data.*.id');

        $this->assertSame([$this->courses['global']->id], $ids);
    }

    #[Test]
    public function public_show_returns_404_outside_the_global_scope(): void
    {
        foreach ($this->courses as $key => $course) {
            $status = $this->getJson("/api/public/courses/{$course->id}", self::HEADERS)->status();

            $this->assertSame($key === 'global' ? 200 : 404, $status, $key);
        }
    }

    #[Test]
    public function public_most_acquired_ranks_only_global_courses(): void
    {
        $buyer = User::factory()->create();
        $buyer->courses()->attach(array_map(fn (Course $course) => $course->id, array_values($this->courses)));

        $ids = $this->getJson('/api/public/courses/most-acquired-courses?time_range=month', self::HEADERS)
            ->assertOk()
            ->json('data.*.id');

        $this->assertSame([$this->courses['global']->id], $ids);
    }

    #[Test]
    public function public_routes_hide_a_dependency_outside_the_global_scope(): void
    {
        $this->courses['global']->update(['course_dependency_id' => $this->courses['other tenant']->id]);

        $this->getJson("/api/public/courses/{$this->courses['global']->id}", self::HEADERS)
            ->assertOk()
            ->assertJsonPath('data.dependency', null);
        $this->getJson('/api/public/courses/list', self::HEADERS)
            ->assertOk()
            ->assertJsonPath('data.0.dependency', null);
    }

    #[Test]
    public function public_routes_return_nothing_when_there_is_no_default_tenant(): void
    {
        $this->defaultTenant->update(['is_default' => false]);

        $this->getJson('/api/public/courses/list', self::HEADERS)->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("/api/public/courses/{$this->courses['global']->id}", self::HEADERS)->assertNotFound();
    }

    private function makeCourse(Tenant $tenant, ?Customer $customer = null): Course
    {
        $instructor = User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => $customer?->id]);

        return Course::factory()->create(['instructor_id' => $instructor->id, 'is_active' => true]);
    }
}
