<?php

namespace Tests\Feature;

use App\DTO\Repository\Course\CourseRepositoryDTO;
use App\Models\Course;
use App\Models\Entity;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use Database\Seeders\CourseHierarchySeeder;
use Database\Seeders\HomepageDataSeeder;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MakesGlobalUsers;
use Tests\TestCase;

class CourseSeedersActiveTest extends TestCase
{
    use MakesGlobalUsers;

    #[Test]
    public function course_hierarchy_seeder_creates_active_courses_listed_publicly()
    {
        $this->makeUsersGlobalByDefault();
        Entity::factory()->create();
        User::factory()->create();

        $this->seed(CourseHierarchySeeder::class);

        $this->assertGreaterThan(0, Course::count());
        $this->assertEquals(0, Course::where('is_active', false)->count());

        $response = $this->getJson('/api/public/courses/list?perPage=50');
        $response->assertOk();
        $this->assertCount(Course::count(), $response->json('data'));
    }

    #[Test]
    public function course_hierarchy_seeder_activates_courses_already_seeded_as_inactive()
    {
        Entity::factory()->create();
        User::factory()->create();

        $this->seed(CourseHierarchySeeder::class);
        Course::query()->update(['is_active' => false]);

        $this->seed(CourseHierarchySeeder::class);

        $this->assertEquals(0, Course::where('is_active', false)->count());
    }

    #[Test]
    public function homepage_seeder_creates_and_reactivates_active_courses()
    {
        User::factory()->create(['email' => 'test@example.com']);

        $this->seed(HomepageDataSeeder::class);
        $this->assertGreaterThan(0, Course::count());
        $this->assertEquals(0, Course::where('is_active', false)->count());

        Course::query()->update(['is_active' => false]);
        $this->seed(HomepageDataSeeder::class);

        $this->assertEquals(0, Course::where('is_active', false)->count());
    }

    #[Test]
    public function course_created_by_the_app_is_inactive_by_default()
    {
        $training = Training::factory()->create();
        $user = User::factory()->create();

        $course = app(CourseRepositoryInterface::class)->create(CourseRepositoryDTO::fromArray([
            'name' => 'Curso do app',
            'training_id' => $training->id,
            'created_by' => $user->id,
            'instructor_id' => $user->id,
            'supervisor_id' => $user->id,
            'price' => 100,
            'workload' => 10,
        ]));

        $this->assertFalse($course->fresh()->is_active);
    }
}
