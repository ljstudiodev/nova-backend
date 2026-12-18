<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Tenant;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MostAcquiredCoursesScopeTest extends TestCase
{
    private function acquire(User $buyer, Course $course): void
    {
        $buyer->courses()->attach($course->id, ['created_at' => now()->startOfMonth()]);
    }

    private function fetchMostAcquired(User $user, string $query = ''): array
    {
        $response = $this->actingAs($user)->getJson(
            "/api/courses/most-acquired-courses?time_range=month$query",
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertSuccessful();

        return collect($response->json('data'))->pluck('courses_acquired', 'id')->all();
    }

    #[Test]
    public function trainer_without_tenant_only_sees_own_courses()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $mine = Course::factory()->create(['instructor_id' => $trainer->id]);
        $other = Course::factory()->create();
        $buyer = User::factory()->create();
        $this->acquire($buyer, $mine);
        $this->acquire($buyer, $other);

        $this->assertSame([$mine->id => 1], $this->fetchMostAcquired($trainer));
    }

    #[Test]
    public function trainer_cannot_override_instructor_id_through_query_string()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $mine = Course::factory()->create(['instructor_id' => $trainer->id]);
        $other = Course::factory()->create();
        $buyer = User::factory()->create();
        $this->acquire($buyer, $mine);
        $this->acquire($buyer, $other);

        $result = $this->fetchMostAcquired($trainer, '&instructor_id=' . $other->instructor_id);

        $this->assertSame([$mine->id => 1], $result);
    }

    #[Test]
    public function trainer_with_tenant_only_counts_buyers_of_the_same_tenant()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $tenant = Tenant::factory()->create();
        $trainer->update(['tenant_id' => $tenant->id]);

        $mine = Course::factory()->create(['instructor_id' => $trainer->id]);
        $this->acquire(User::factory()->create(['tenant_id' => $tenant->id]), $mine);
        $this->acquire(User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]), $mine);

        $this->assertSame([$mine->id => 1], $this->fetchMostAcquired($trainer));
    }

    #[Test]
    public function trainer_cannot_override_tenant_id_through_query_string()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $tenant = Tenant::factory()->create();
        $foreign = Tenant::factory()->create();
        $trainer->update(['tenant_id' => $tenant->id]);

        $mine = Course::factory()->create(['instructor_id' => $trainer->id]);
        $this->acquire(User::factory()->create(['tenant_id' => $tenant->id]), $mine);
        $this->acquire(User::factory()->create(['tenant_id' => $foreign->id]), $mine);
        $this->acquire(User::factory()->create(['tenant_id' => $foreign->id]), $mine);

        $this->assertSame([$mine->id => 1], $this->fetchMostAcquired($trainer, '&tenant_id=' . $foreign->id));
    }

    #[Test]
    public function director_only_counts_buyers_of_own_tenant()
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $course = Course::factory()->create();
        $this->acquire(User::factory()->create(['tenant_id' => $director->tenant_id]), $course);
        $this->acquire(User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]), $course);

        $this->assertSame([$course->id => 1], $this->fetchMostAcquired($director));
    }

    #[Test]
    public function manager_only_counts_buyers_of_own_customer()
    {
        $manager = $this->authenticatedUser(RoleNames::MANAGER->value);
        $course = Course::factory()->create();
        // quem pertence ao customer tambem herda o tenant dele (Manager e filtrado por customer_id e tenant_id em AND)
        $this->acquire(User::factory()->create([
            'customer_id' => $manager->customer_id,
            'tenant_id' => $manager->tenant_id,
        ]), $course);
        $this->acquire(User::factory()->create(['tenant_id' => $manager->tenant_id]), $course);
        $this->acquire(User::factory()->create(), $course);

        $this->assertSame([$course->id => 1], $this->fetchMostAcquired($manager));
    }

    #[Test]
    public function director_can_filter_by_instructor_id_inside_own_tenant()
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);
        $buyer = User::factory()->create(['tenant_id' => $director->tenant_id]);
        $c1 = Course::factory()->create();
        $c2 = Course::factory()->create();
        $this->acquire($buyer, $c1);
        $this->acquire($buyer, $c2);

        $this->assertSame([$c1->id => 1], $this->fetchMostAcquired($director, '&instructor_id=' . $c1->instructor_id));
    }

    #[Test]
    public function admin_sees_everything_and_can_filter_by_tenant()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $tenantA = Tenant::factory()->create();
        $course = Course::factory()->create();
        $this->acquire(User::factory()->create(['tenant_id' => $tenantA->id]), $course);
        $this->acquire(User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]), $course);

        $this->assertSame([$course->id => 2], $this->fetchMostAcquired($admin));
        $this->assertSame([$course->id => 1], $this->fetchMostAcquired($admin, '&tenant_id=' . $tenantA->id));
    }

    #[Test]
    public function non_admin_cannot_use_created_by()
    {
        $director = $this->authenticatedUser(RoleNames::DIRECTOR->value);

        $response = $this->actingAs($director)->getJson(
            '/api/courses/most-acquired-courses?time_range=month&created_by=1',
            ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt']
        );

        $response->assertStatus(422);
    }
}
