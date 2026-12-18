<?php

namespace Service;

use App\DTO\Repository\Trail\TrailRepositoryDTO;
use App\DTO\Service\TrailServiceDTO;
use App\Models\Course;
use App\Models\Trail;
use App\Models\User;
use App\Repositories\Contracts\TrailRepositoryInterface;
use App\Services\Implementation\TrailService;
use App\Validators\TrailValidator;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrailServiceTest extends TestCase
{
    #[Test]
    public function it_returns_correct_json_structure_for_trails_list_and_default_paginate_qtd()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $user = Trail::factory()->create();

        $trails = Trail::factory()->count(15)->create([
            'created_by' => $user->id,
        ]);

        foreach ($trails as $trail) {
            $trail->courses()->attach([
                $course1->id => [
                    'order' => 1,
                ],
                $course2->id => [
                    'order' => 2,
                ],
            ]);
        }

        $paginated = new LengthAwarePaginator($trails->take(10), 10,10,1);

        $dto = TrailServiceDTO::fromArray([]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrails')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(10, $result->items());
        foreach ($result->items() as $key => $data) {
            $this->assertEquals($trails[$key]->id, $data->id);
            $this->assertEquals($trails[$key]->name, $data->name);
            $this->assertEquals($trails[$key]->created_at, $data->created_at);
            $this->assertEquals($trails[$key]->updated_at, $data->updated_at);
            $this->assertInstanceOf(User::class, $data->creator);
            $this->assertEquals($trails[$key]->courses->first()->course_id , $data->courses->first()->course_id);
            $this->assertEquals($trails[$key]->courses->first()->order , $data->courses->first()->order);
            $this->assertEquals($trails[$key]->courses->last()->course_id , $data->courses->last()->course_id);
            $this->assertEquals($trails[$key]->courses->last()->order , $data->courses->last()->order);
        }
    }

    #[Test]
    public function it_returns_pagination_quantity_list()
    {
        $trail = Trail::factory()->count(10)->create();
        $paginated = new LengthAwarePaginator($trail->take(8), 10,8,1);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrails')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $dto = TrailServiceDTO::fromArray([
            'perPage' => 8
        ]);

        $service = new TrailService($trailRepository, new TrailValidator());
        $result = $service->list($dto);

        $this->assertIsArray($result->items());
        $this->assertCount(8, $result->items());
    }

    #[Test]
    public function it_filters_trails_list_by_one_user_id()
    {
        $userMock = User::factory()->create();
        $trailFiltered = Trail::factory()->create(['created_by' => $userMock->id]);
        Trail::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$trailFiltered]), 10,8,1);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrails')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $dto = TrailServiceDTO::fromArray([
            'created_by' => $userMock->id
        ]);

        $service = new TrailService($trailRepository, new TrailValidator());
        $result = $service->list($dto);

        $this->assertCount(1, $result->items());
        $this->assertEquals($trailFiltered->name, $result->items()[0]->name);
    }

    #[Test]
    public function it_filters_trails_list_by_multiple_users_id()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        $trail1 = Trail::factory()->create(['created_by' => $user1->id]);
        $trail2 = Trail::factory()->create(['created_by' => $user2->id]);
        Trail::factory()->create();
        $paginated = new LengthAwarePaginator(collect([$trail1, $trail2]), 10,8,1);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrails')
            ->once()
            ->andReturn($paginated);
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $dto = TrailServiceDTO::fromArray([
            'created_by' => [$user1->id, $user2->id],
        ]);

        $service = new TrailService($trailRepository, new TrailValidator());
        $result = $service->list($dto);

        $this->assertCount(2, $result->items());
        $this->assertEquals($trail1->name, $result->items()[0]->name);
        $this->assertEquals($trail2->name, $result->items()[1]->name);
    }

    #[Test]
    public function it_fails_filters_trails_list_by_user_id()
    {
        $userMock = User::factory()->create();

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('getTrails');
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $dto = TrailServiceDTO::fromArray([
            'created_by' => [$userMock->name]
        ]);

        $service = new TrailService($trailRepository, new TrailValidator());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The created by must be an integer or an array of integers.');
        $service->list($dto);
    }

    #[Test]
    public function it_returns_correct_data_types_for_trail_find_by_id()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $user = User::factory()->create();

        $trail = Trail::factory()->create([
            'created_by' => $user->id,
        ]);
        $trail->courses()->attach([
            $course1->id => [
                'order' => 1,
            ],
            $course2->id => [
                'order' => 2,
            ],
        ]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrailById')
            ->once()
            ->andReturn($trail);

        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());
        $data = $service->show($trail->id);

        $this->assertEquals($trail->id, $data->id);
        $this->assertEquals($trail->name, $data->name);
        $this->assertEquals($trail->created_at, $data->created_at);
        $this->assertEquals($trail->updated_at, $data->updated_at);
        $this->assertInstanceOf(User::class, $data->creator);
        $this->assertEquals($trail->courses->first()->course_id , $data->courses->first()->course_id);
        $this->assertEquals($trail->courses->first()->order , $data->courses->first()->order);
        $this->assertEquals($trail->courses->last()->course_id, $data->courses->last()->course_id);
        $this->assertEquals($trail->courses->last()->order , $data->courses->last()->order);
    }

    #[Test]
    public function it_returns_for_non_existent_trail_find_by_id()
    {
        $randomId = random_int(3,10);
        Trail::factory()->create(['id' => 2]);
        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrailById')
            ->once()
            ->with($randomId)
            ->andThrow(new ModelNotFoundException());
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $this->expectException(ModelNotFoundException::class);
        $service->show($randomId);
    }

    #[Test]
    public function it_creates_trail_and_returns_correct_structure()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $user = User::factory()->create();

        $trail = Trail::factory()->create([
            'created_by' => $user->id,
        ]);
        $trail->courses()->attach([
            $course1->id => [
                'order' => 1,
            ],
            $course2->id => [
                'order' => 2,
            ],
        ]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('create')
            ->once()
            ->andReturn($trail);
        $trailRepository->shouldReceive('syncTrailCourses')
            ->once()
            ->andReturnNull();
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'is_public' => true,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1
                ],
                [
                    'course_id' => $course2->id,
                    'order' => 2
                ]
            ],
        ]);
        $data = $service->create($dto);

        $this->assertEquals($trail->id, $data->id);
        $this->assertEquals($trail->name, $data->name);
        $this->assertEquals($trail->created_at, $data->created_at);
        $this->assertEquals($trail->updated_at, $data->updated_at);
        $this->assertInstanceOf(User::class, $data->creator);
        $this->assertEquals($trail->courses->first()->course_id , $data->courses->first()->course_id);
        $this->assertEquals($trail->courses->first()->order , $data->courses->first()->order);
        $this->assertEquals($trail->courses->last()->course_id, $data->courses->last()->course_id);
        $this->assertEquals($trail->courses->last()->order , $data->courses->last()->order);
    }

    #[Test]
    public function it_creates_trail_without_courses_and_returns_correct_structure()
    {
        $user = User::factory()->create();

        $trail = Trail::factory()->create([
            'created_by' => $user->id,
        ]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('create')
            ->once()
            ->andReturn($trail);
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'is_public' => true,
            'courses' => [],
        ]);
        $data = $service->create($dto);

        $this->assertEquals($trail->id, $data->id);
        $this->assertEquals($trail->name, $data->name);
        $this->assertEquals($trail->created_at, $data->created_at);
        $this->assertEquals($trail->updated_at, $data->updated_at);
        $this->assertInstanceOf(User::class, $data->creator);
    }

    #[Test]
    public function it_validates_if_user_exists_on_create()
    {
        $randomId = random_int(2,10);

        $user = User::factory()->create(['id' => 99]);

        $course1 = Course::factory()->create(['created_by' => $user->id]);
        $course2 = Course::factory()->create(['created_by' => $user->id]);

        $trail = Trail::factory()->create();
        $trail->courses()->attach([
            $course1->id => [
                'order' => 1,
            ],
            $course2->id => [
                'order' => 1,
            ],
        ]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('create');
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $randomId,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1
                ],
                [
                    'course_id' => $course2->id,
                    'order' => 2
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_if_courses_exists_on_create()
    {
        $randomId1 = random_int(3,10);
        $randomId2 = random_int(11,20);

        Course::factory()->create(['id' => 1]);
        Course::factory()->create(['id' => 2]);


        $user = User::factory()->create(['id' => 99]);

        Trail::factory()->create();

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('create');

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'courses' => [
                [
                    'course_id' => $randomId1,
                    'order' => 1,
                ],
                [
                    'course_id' => $randomId2,
                    'order' => 2,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_validates_trail_id_and_course_id_already_exists_create()
    {
        $course1 = Course::factory()->create();

        $user = User::factory()->create();

        Trail::factory()->create();

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('create');
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1,
                ],
                [
                    'course_id' => $course1->id,
                    'order' => 2,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->create($dto);
    }

    #[Test]
    public function it_updates_trail_and_returns_correct_structure()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $user = User::factory()->create();

        $trail = Trail::factory()->create([
            'created_by' => $user->id,
        ]);
        $trail->courses()->attach([
            $course1->id => [
                'order' => 1,
            ],
            $course2->id => [
                'order' => 2,
            ],
        ]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrailById')
            ->once()
            ->andReturn($trail);
        $trailRepository->shouldReceive('update')
            ->once()
            ->andReturn($trail);
        $trailRepository->shouldReceive('syncTrailCourses')
            ->once()
            ->andReturnNull();
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'is_public' => true,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1
                ],
                [
                    'course_id' => $course2->id,
                    'order' => 2
                ]
            ],
        ]);
        $data = $service->update($dto, $trail->id);

        $this->assertEquals($trail->id, $data->id);
        $this->assertEquals($trail->name, $data->name);
        $this->assertEquals($trail->created_at, $data->created_at);
        $this->assertEquals($trail->updated_at, $data->updated_at);
        $this->assertInstanceOf(User::class, $data->creator);
        $this->assertEquals($trail->courses->first()->course_id , $data->courses->first()->course_id);
        $this->assertEquals($trail->courses->first()->order , $data->courses->first()->order);
        $this->assertEquals($trail->courses->last()->course_id, $data->courses->last()->course_id);
        $this->assertEquals($trail->courses->last()->order , $data->courses->last()->order);
    }

    #[Test]
    public function it_updates_trail_without_courses_and_returns_correct_structure()
    {
        $user = User::factory()->create();

        $trail = Trail::factory()->create([
            'created_by' => $user->id,
        ]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrailById')
            ->once()
            ->andReturn($trail);
        $trailRepository->shouldReceive('update')
            ->once()
            ->andReturn($trail);
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'is_public' => true,
        ]);
        $data = $service->update($dto, $trail->id);

        $this->assertEquals($trail->id, $data->id);
        $this->assertEquals($trail->name, $data->name);
        $this->assertEquals($trail->created_at, $data->created_at);
        $this->assertEquals($trail->updated_at, $data->updated_at);
        $this->assertInstanceOf(User::class, $data->creator);
    }

    #[Test]
    public function it_syncs_courses_when_courses_sent_as_empty_array_on_update()
    {
        $course = Course::factory()->create();
        $user = User::factory()->create();

        $trail = Trail::factory()->create([
            'created_by' => $user->id,
        ]);
        $trail->courses()->attach([$course->id => ['order' => 1]]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('getTrailById')->once()->andReturn($trail);
        $trailRepository->shouldReceive('update')->once()->andReturn($trail);
        $trailRepository->shouldReceive('syncTrailCourses')
            ->once()
            ->withArgs(fn ($dto, $updatedTrail) => $dto->courses === [])
            ->andReturnNull();
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'is_public' => true,
            'courses' => [],
        ]);
        $service->update($dto, $trail->id);
    }

    #[Test]
    public function it_validates_if_user_exists_on_update()
    {
        $randomId = random_int(2,10);

        $user = User::factory()->create(['id' => 99]);

        $course1 = Course::factory()->create(['created_by' => $user->id]);
        $course2 = Course::factory()->create(['created_by' => $user->id]);

        $trail = Trail::factory()->create();
        $trail->courses()->attach([
            $course1->id => [
                'order' => 1,
            ],
            $course2->id => [
                'order' => 1,
            ],
        ]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('update');
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $randomId,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1
                ],
                [
                    'course_id' => $course2->id,
                    'order' => 2
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $trail->id);
    }

    #[Test]
    public function it_validates_if_courses_exists_on_update()
    {
        $randomId1 = random_int(3,10);
        $randomId2 = random_int(11,20);

        Course::factory()->create(['id' => 1]);
        Course::factory()->create(['id' => 2]);


        $user = User::factory()->create(['id' => 99]);

        $trail = Trail::factory()->create();

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('update');

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'courses' => [
                [
                    'course_id' => $randomId1,
                    'order' => 1,
                ],
                [
                    'course_id' => $randomId2,
                    'order' => 2,
                ]
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $trail->id);
    }

    #[Test]
    public function it_validates_trail_id_and_course_id_already_exists_update()
    {
        $course1 = Course::factory()->create();
        $user = User::factory()->create();

        $trail = Trail::factory()->create();
        $trail->courses()->attach([
            $course1->id => [
                'order' => 1,
            ],
        ]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('update');
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());

        $dto = TrailServiceDTO::fromArray([
            'name' => 'New Trail',
            'created_by' => $user->id,
            'courses' => [
                [
                    'course_id' => $course1->id,
                    'order' => 1
                ],
                [
                    'course_id' => $course1->id,
                    'order' => 2,
                ],
            ],
        ]);

        $this->expectException(ValidationException::class);
        $service->update($dto, $trail->id);
    }

    #[Test]
    public function it_deletes_trail()
    {
        $trail = Trail::factory()->create();

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('delete')
            ->once();
        $trailRepository->shouldReceive('getTrailById')
            ->once()
            ->andReturn($trail);

        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());


        $service->delete($trail->id);
    }

    // -------------------------------------------------------------------------
    // setTrailCompleted
    // -------------------------------------------------------------------------

    #[Test]
    public function it_marks_trail_as_completed_when_all_its_courses_are_in_completed_ids()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $trail = Trail::factory()->create();
        $trail->courses()->attach([
            $course1->id => ['order' => 1],
            $course2->id => ['order' => 2],
        ]);
        $trail->load('courses');

        $trails = new EloquentCollection([$trail]);
        $completeIds = collect([$course1->id, $course2->id]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('update')
            ->once()
            ->withArgs(function (TrailRepositoryDTO $dto, Trail $updatedTrail) use ($trail) {
                return $updatedTrail->is($trail) && $dto->completed_at !== null;
            })
            ->andReturn($trail);
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());
        $service->setTrailCompleted($trails, $completeIds);
    }

    #[Test]
    public function it_does_not_mark_trail_as_completed_when_some_course_is_missing_from_completed_ids()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $trail = Trail::factory()->create();
        $trail->courses()->attach([
            $course1->id => ['order' => 1],
            $course2->id => ['order' => 2],
        ]);
        $trail->load('courses');

        $trails = new EloquentCollection([$trail]);
        $completeIds = collect([$course1->id]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('update');
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());
        $service->setTrailCompleted($trails, $completeIds);
    }

    #[Test]
    public function it_does_not_mark_trail_without_courses_as_completed()
    {
        $trail = Trail::factory()->create();
        $trail->load('courses');

        $trails = new EloquentCollection([$trail]);
        $completeIds = collect([1, 2, 3]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldNotReceive('update');
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());
        $service->setTrailCompleted($trails, $completeIds);
    }

    #[Test]
    public function it_processes_each_trail_independently_when_completing_multiple_trails()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        $completedTrail = Trail::factory()->create();
        $completedTrail->courses()->attach($course1->id, ['order' => 1]);
        $completedTrail->load('courses');

        $incompleteTrail = Trail::factory()->create();
        $incompleteTrail->courses()->attach($course2->id, ['order' => 1]);
        $incompleteTrail->load('courses');

        $trails = new EloquentCollection([$completedTrail, $incompleteTrail]);
        $completeIds = collect([$course1->id]);

        $trailRepository = Mockery::mock(TrailRepositoryInterface::class);
        $trailRepository->shouldReceive('update')
            ->once()
            ->withArgs(function (TrailRepositoryDTO $dto, Trail $updatedTrail) use ($completedTrail) {
                return $updatedTrail->is($completedTrail);
            })
            ->andReturn($completedTrail);
        $this->app->instance(TrailRepositoryInterface::class, $trailRepository);

        $service = new TrailService($trailRepository, new TrailValidator());
        $service->setTrailCompleted($trails, $completeIds);
    }
}
