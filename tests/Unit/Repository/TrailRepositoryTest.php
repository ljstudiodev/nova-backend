<?php

namespace Repository;

use App\DTO\Repository\Trail\TrailCoursesRepositoryDTO;
use App\DTO\Repository\Trail\TrailRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Course;
use App\Models\Trail;
use App\Models\User;
use App\Repositories\Implementation\TrailRepository;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrailRepositoryTest extends TestCase
{
    private TrailRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(TrailRepository::class);
    }

    #[Test]
    public function it_creates_trail()
    {
        $dto = TrailRepositoryDTO::fromArray([
            'name' => 'Test Trail',
            'created_by' => Trail::factory()->create()->id,
            'is_public' => true,
        ]);

        $trail = $this->repository->create($dto);

        $this->assertInstanceOf(Trail::class, $trail);
        $this->assertEquals($dto->name, $trail->name);
        $this->assertEquals($dto->created_by, $trail->creator->id);
        $this->assertDatabaseHas('trails', ['name' => $dto->name]);
    }

    #[Test]
    public function it_gets_trails_by_name()
    {
        Trail::factory()->create(['name' => 'Alpha Trail']);
        Trail::factory()->create(['name' => 'Beta Trail']);
        Trail::factory()->create(['name' => 'Gamma Trail']);

        $dto = TrailRepositoryDTO::fromArray([
            'name' => 'Alpha Trail',
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(1, $trails->total());
        $this->assertCount(1, $trails->items());
        $this->assertEquals('Alpha Trail', $trails->first()->name);
    }

    #[Test]
    public function it_gets_trails_by_is_public_true()
    {
        Trail::factory()->create(['name' => 'Alpha Trail', 'is_public' => true]);
        Trail::factory()->create(['name' => 'Beta Trail', 'is_public' => false]);

        $dto = TrailRepositoryDTO::fromArray([
            'is_public' => true,
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(1, $trails->total());
        $this->assertCount(1, $trails->items());
        $this->assertEquals('Alpha Trail', $trails->first()->name);
    }

    #[Test]
    public function it_gets_trails_by_is_public_false()
    {
        Trail::factory()->create(['name' => 'Alpha Trail', 'is_public' => true]);
        Trail::factory()->create(['name' => 'Beta Trail', 'is_public' => false]);

        $dto = TrailRepositoryDTO::fromArray([
            'is_public' => false,
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(1, $trails->total());
        $this->assertCount(1, $trails->items());
        $this->assertEquals('Beta Trail', $trails->first()->name);
    }

    #[Test]
    public function it_gets_all_trails_regardless_of_is_public_when_not_filtered()
    {
        Trail::factory()->create(['name' => 'Alpha Trail', 'is_public' => true]);
        Trail::factory()->create(['name' => 'Beta Trail', 'is_public' => false]);

        $dto = TrailRepositoryDTO::fromArray([]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(2, $trails->total());
        $this->assertCount(2, $trails->items());
    }

    #[Test]
    public function it_gets_trails_by_one_created_by()
    {
        $user = User::factory()->create(['id' => 99]);
        Trail::factory()->create(['created_by' => $user->id]);
        Trail::factory()->create(['created_by' => 100]);
        Trail::factory()->create(['created_by' => 101]);

        $dto = TrailRepositoryDTO::fromArray([
            'created_by' => $user->id,
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(1, $trails->total());
        $this->assertCount(1, $trails->items());
        $this->assertEquals($user->id, $trails->first()->creator->id);
    }

    #[Test]
    public function it_gets_trails_by_multiple_created_by()
    {
        $user1 = User::factory()->create(['id' => 99]);
        $user2 = User::factory()->create(['id' => 100]);

        Trail::factory()->create(['created_by' => $user1->id]);
        Trail::factory()->create(['created_by' => $user2->id]);
        Trail::factory()->create(['created_by' => 101]);

        $dto = TrailRepositoryDTO::fromArray([
            'created_by' => [$user1->id, $user2->id],
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(2, $trails->total());
        $this->assertCount(2, $trails->items());
        $this->assertEquals($user1->id, $trails->first()->creator->id);
        $this->assertEquals($user2->id, $trails->last()->creator->id);
    }

    #[Test]
    public function it_gets_trails_by_created_at()
    {
        Trail::factory()->create(['created_at' => '2026-01-01']);
        $trail1 = Trail::factory()->create(['created_at' => '2026-01-03']);
        $trail2 = Trail::factory()->create(['created_at' => '2026-01-05']);

        $dto = TrailRepositoryDTO::fromArray([
            'created_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(2, $trails->total());
        $this->assertCount(2, $trails->items());
        $this->assertEquals($trail1->name, $trails->first()->name);
        $this->assertEquals($trail2->name, $trails->last()->name);
    }

    #[Test]
    public function it_gets_trails_by_updated_at()
    {
        Trail::factory()->create(['updated_at' => '2026-01-01']);
        $trail1 = Trail::factory()->create(['updated_at' => '2026-01-03']);
        $trail2 = Trail::factory()->create(['updated_at' => '2026-01-05']);

        $dto = TrailRepositoryDTO::fromArray([
            'updated_at' => ['2026-01-02', '2026-01-06'],
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(2, $trails->total());
        $this->assertCount(2, $trails->items());
        $this->assertEquals($trail1->name, $trails->first()->name);
        $this->assertEquals($trail2->name, $trails->last()->name);
    }

    #[Test]
    public function it_gets_trails_by_completed_at()
    {
        Trail::factory()->create(['completed_at' => null]);
        $trail1 = Trail::factory()->create(['completed_at' => '2026-03-01 10:00:00']);
        $trail2 = Trail::factory()->create(['completed_at' => '2026-03-15 10:00:00']);

        $dto = TrailRepositoryDTO::fromArray([
            'completed_at' => ['2026-02-28', '2026-03-20'],
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(2, $trails->total());
        $this->assertCount(2, $trails->items());
        $this->assertEquals($trail1->name, $trails->first()->name);
        $this->assertEquals($trail2->name, $trails->last()->name);
    }

    #[Test]
    public function it_excludes_trails_outside_the_completed_at_range()
    {
        Trail::factory()->create(['completed_at' => '2026-01-01 10:00:00']);

        $dto = TrailRepositoryDTO::fromArray([
            'completed_at' => ['2026-02-01', '2026-03-01'],
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(0, $trails->total());
    }

    #[Test]
    public function it_excludes_uncompleted_trails_when_filtering_by_completed_at()
    {
        Trail::factory()->create(['completed_at' => null]);

        $dto = TrailRepositoryDTO::fromArray([
            'completed_at' => ['2026-01-01', '2026-12-31'],
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(0, $trails->total());
    }

    #[Test]
    public function it_gets_all_trails_when_no_filter_with_paginate_set()
    {
        Trail::factory()->count(10)->create();

        $dto = TrailRepositoryDTO::fromArray(['perPage' => 5]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(10, $trails->total());
        $this->assertCount(5, $trails->items());
    }

    #[Test]
    public function it_gets_all_trails_when_no_filter_with_no_paginate_set()
    {
        Trail::factory()->count(15)->create();

        $dto = TrailRepositoryDTO::fromArray([]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(15, $trails->total());
        $this->assertCount(10, $trails->items());
    }

    #[Test]
    public function it_gets_all_trails_when_perpage_is_all()
    {
        Trail::factory()->count(12)->create();

        $dto = TrailRepositoryDTO::fromArray([
            'perPage' => 'all',
        ]);

        $result = $this->repository->getTrails($dto);

        $this->assertInstanceOf(\Illuminate\Database\Eloquent\Collection::class, $result);
        $this->assertCount(12, $result);
    }

    #[Test]
    public function it_gets_all_trails_when_no_filter_with_order_column_and_order_direction_set()
    {
        $trail1 = Trail::factory()->create(['name' => 'TrailC']);
        $trail2 = Trail::factory()->create(['name' => 'TrailA']);
        $trail3 = Trail::factory()->create(['name' => 'TrailB']);

        $dto = TrailRepositoryDTO::fromArray([
            'orderColumn' => 'name',
            'orderDirection' => OrderDirection::DESC,
        ]);

        $trails = $this->repository->getTrails($dto);

        $this->assertEquals(3, $trails->total());
        $this->assertCount(3, $trails->items());
        $this->assertEquals($trail1->name, $trails[0]->name);
        $this->assertEquals($trail3->name, $trails[1]->name);
        $this->assertEquals($trail2->name, $trails[2]->name);
    }

    #[Test]
    public function it_gets_trail_by_id()
    {
        $trail = Trail::factory()->create(['name' => 'Specific Trail']);

        $foundTrail = $this->repository->getTrailById($trail->id);

        $this->assertNotNull($foundTrail);
        $this->assertEquals('Specific Trail', $foundTrail->name);
        $this->assertEquals($trail->id, $foundTrail->id);
    }

    #[Test]
    public function it_updates_trail()
    {
        $oldTrail = Trail::factory()->create([
            'name' => 'Test Trail',
            'created_by' => User::factory()->create()->id,
        ]);

        $dto = TrailRepositoryDTO::fromArray([
            'name' => 'Test Trail',
            'created_by' => User::factory()->create()->id,
        ]);

        $updatedTrail = $this->repository->update($dto, $oldTrail);

        $this->assertInstanceOf(Trail::class, $updatedTrail);
        $this->assertEquals($dto->name, $updatedTrail->name);
        $this->assertEquals($dto->created_by, $updatedTrail->creator->id);
        $this->assertDatabaseHas('trails', ['name' => $dto->name]);
    }

    #[Test]
    public function it_keeps_existing_values_on_partial_update()
    {
        $oldUser = User::factory()->create();
        $newUser = User::factory()->create();

        $trail = Trail::factory()->create([
            'name' => 'Test Trail',
            'created_by' => $oldUser,
        ]);

        $dto = TrailRepositoryDTO::fromArray([
            'created_by' => $newUser->id,
        ]);

        $updatedTrail = $this->repository->update($dto, $trail);

        $this->assertInstanceOf(Trail::class, $updatedTrail);
        $this->assertEquals($dto->created_by, $updatedTrail->creator->id);
        $this->assertDatabaseHas('trails', ['created_by' => $dto->created_by]);
    }

    #[Test]
    public function it_updates_trail_completed_at()
    {
        $trail = Trail::factory()->create(['completed_at' => null]);
        $completedAt = now()->format('Y-m-d H:i:s');

        $dto = TrailRepositoryDTO::fromArray([
            'completed_at' => $completedAt,
        ]);

        $updatedTrail = $this->repository->update($dto, $trail);

        $this->assertNotNull($updatedTrail->completed_at);
        $this->assertDatabaseHas('trails', [
            'id' => $trail->id,
            'completed_at' => $completedAt,
        ]);
    }

    #[Test]
    public function it_keeps_completed_at_when_not_provided_on_partial_update()
    {
        $completedAt = '2026-01-01 10:00:00';
        $trail = Trail::factory()->create(['completed_at' => $completedAt]);

        $dto = TrailRepositoryDTO::fromArray([
            'name' => 'Renamed Trail',
        ]);

        $updatedTrail = $this->repository->update($dto, $trail);

        $this->assertEquals($completedAt, $updatedTrail->completed_at->format('Y-m-d H:i:s'));
    }

    #[Test]
    public function it_deletes_trail()
    {
        $trail = Trail::factory()->create();

        $this->repository->delete($trail);

        $this->assertSoftDeleted('trails', ['id' => $trail->id]);
    }

    #[Test]
    public function it_sync_trail_courses(){
        $trail = Trail::factory()->create();
        $course1 = Course::factory()->create(['id' => 18]);
        $course2 = Course::factory()->create(['id' => 20]);
        $course3 = Course::factory()->create(['id' => 30]);

        $dto = TrailCoursesRepositoryDTO::fromArray([
            [
                'course_id' => $course1->id,
                'order' => 1
            ],
            [
                'course_id' => $course2->id,
                'order' => 2
            ],
            [
                'course_id' => $course3->id,
                'order' => 2
            ]
        ]);

        $this->repository->syncTrailCourses($dto, $trail);

        $this->assertDatabaseHas('trail_has_courses', [
            'trail_id'  => $trail->id,
            'course_id'=> $course1->id,
            'order' => 1
        ]);

        $this->assertDatabaseHas('trail_has_courses', [
            'trail_id'  => $trail->id,
            'course_id'=> $course2->id,
            'order' => 2
        ]);

        $this->assertDatabaseHas('trail_has_courses', [
            'trail_id'  => $trail->id,
            'course_id'=> $course3->id,
            'order' => 2
        ]);

        $this->assertDatabaseCount('trail_has_courses', 3);
    }

    #[Test]
    public function it_eager_loads_creator_and_courses_on_list()
    {
        $trail = Trail::factory()->create();
        $trail->courses()->attach(Course::factory()->create()->id, ['order' => 1]);

        $found = $this->repository->getTrails(TrailRepositoryDTO::fromArray(['perPage' => 'all']))->firstWhere('id', $trail->id);

        $this->assertTrue($found->relationLoaded('creator'));
        $this->assertTrue($found->relationLoaded('courses'));
    }

    #[Test]
    public function it_returns_the_trail_courses_ordered_by_the_pivot_order()
    {
        $trail = Trail::factory()->create();
        $first = Course::factory()->create();
        $second = Course::factory()->create();
        $third = Course::factory()->create();
        $trail->courses()->attach([
            $third->id => ['order' => 3],
            $first->id => ['order' => 1],
            $second->id => ['order' => 2],
        ]);

        $found = $this->repository->getTrails(TrailRepositoryDTO::fromArray(['perPage' => 'all']))->firstWhere('id', $trail->id);

        $this->assertSame([$first->id, $second->id, $third->id], $found->courses->pluck('id')->all());
        $this->assertSame([1, 2, 3], $found->courses->map(fn ($course) => $course->pivot->order)->all());
    }

    #[Test]
    public function it_returns_the_order_saved_by_sync_trail_courses_when_reading_the_trail()
    {
        $trail = Trail::factory()->create();
        $a = Course::factory()->create();
        $b = Course::factory()->create();

        $this->repository->syncTrailCourses(TrailCoursesRepositoryDTO::fromArray([
            ['course_id' => $a->id, 'order' => 2],
            ['course_id' => $b->id, 'order' => 1],
        ]), $trail);

        $found = $this->repository->getTrails(TrailRepositoryDTO::fromArray(['perPage' => 'all']))->firstWhere('id', $trail->id);

        $this->assertSame([$b->id, $a->id], $found->courses->pluck('id')->all());
    }

    #[Test]
    public function it_lists_public_trails_of_other_users_when_not_filtering_by_creator()
    {
        $other = User::factory()->create();
        $mine = User::factory()->create();
        $othersPublic = Trail::factory()->create(['created_by' => $other->id, 'is_public' => true]);
        Trail::factory()->create(['created_by' => $other->id, 'is_public' => false]);
        $minePublic = Trail::factory()->create(['created_by' => $mine->id, 'is_public' => true]);

        $result = $this->repository->getTrails(TrailRepositoryDTO::fromArray(['is_public' => true, 'perPage' => 'all']));

        $this->assertEqualsCanonicalizing([$othersPublic->id, $minePublic->id], $result->pluck('id')->all());
    }
}
