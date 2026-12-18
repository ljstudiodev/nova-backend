<?php

namespace Service;

use App\DTO\Service\Course\CoursesByUserPreferencesServiceDTO;
use App\Models\Course;
use App\Models\Preference;
use App\Models\Training;
use App\Models\User;
use App\Repositories\Contracts\Course\CoursesByUserPreferenceRepositoryInterface;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use App\Services\Implementation\Course\CoursesByUserPreferenceService;
use App\Validators\Course\CoursesByUserPreferenceValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CoursesByUserPreferenceServiceTest extends TestCase
{
    #[Test]
    public function it_returns_paginator_when_user_has_preferences()
    {
        $user      = User::factory()->create();
        $training  = Training::factory()->create();
        $course1   = Course::factory()->create(['training_id' => $training->id]);
        $course2   = Course::factory()->create(['training_id' => $training->id]);

        $preference = Preference::factory()->create(['user_id' => $user->id]);
        $preferences = new Collection([$preference]);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferencesByUser')
            ->once()
            ->with($user->id)
            ->andReturn($preferences);

        $paginated = new LengthAwarePaginator([$course1, $course2], 2, 10, 1);

        $coursesByUserPreferenceRepository = Mockery::mock(CoursesByUserPreferenceRepositoryInterface::class);
        $coursesByUserPreferenceRepository->shouldReceive('getCourses')
            ->once()
            ->andReturn($paginated);

        $service = new CoursesByUserPreferenceService(
            $coursesByUserPreferenceRepository,
            new CoursesByUserPreferenceValidator(),
            $preferenceRepository
        );

        $dto    = CoursesByUserPreferencesServiceDTO::fromArray(['user_id' => $user->id]);
        $result = $service->list($dto);

        $this->assertInstanceOf(LengthAwarePaginator::class, $result);
        $this->assertCount(2, $result->items());
        $this->assertEquals($course1->id, $result->items()[0]->id);
        $this->assertEquals($course2->id, $result->items()[1]->id);
    }

    #[Test]
    public function it_throws_validation_exception_when_user_has_no_preferences()
    {
        $user = User::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferencesByUser')
            ->atLeast()->once()
            ->andReturnUsing(fn() => collect([]));

        // Diagnóstico: verifica que o mock retorna coleção vazia
        $returned = $preferenceRepository->getPreferencesByUser($user->id);
        $this->assertTrue($returned->isEmpty(), 'Mock deve retornar coleção vazia');

        $coursesByUserPreferenceRepository = Mockery::mock(CoursesByUserPreferenceRepositoryInterface::class);

        $service = new CoursesByUserPreferenceService(
            $coursesByUserPreferenceRepository,
            new CoursesByUserPreferenceValidator(),
            $preferenceRepository
        );

        $dto = CoursesByUserPreferencesServiceDTO::fromArray(['user_id' => $user->id]);

        try {
            $service->list($dto);
            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('preferences', $e->errors());
        }
    }

    #[Test]
    public function it_throws_validation_exception_when_user_id_does_not_exist()
    {
        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('getPreferencesByUser');

        $coursesByUserPreferenceRepository = Mockery::mock(CoursesByUserPreferenceRepositoryInterface::class);
        $coursesByUserPreferenceRepository->shouldNotReceive('getCourses');

        $service = new CoursesByUserPreferenceService(
            $coursesByUserPreferenceRepository,
            new CoursesByUserPreferenceValidator(),
            $preferenceRepository
        );

        $dto = CoursesByUserPreferencesServiceDTO::fromArray(['user_id' => 99999]);

        $this->expectException(ValidationException::class);
        $service->list($dto);
    }

    #[Test]
    public function it_throws_validation_exception_when_order_column_is_invalid()
    {
        $user = User::factory()->create();

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldNotReceive('getPreferencesByUser');

        $coursesByUserPreferenceRepository = Mockery::mock(CoursesByUserPreferenceRepositoryInterface::class);
        $coursesByUserPreferenceRepository->shouldNotReceive('getCourses');

        $service = new CoursesByUserPreferenceService(
            $coursesByUserPreferenceRepository,
            new CoursesByUserPreferenceValidator(),
            $preferenceRepository
        );

        $dto = CoursesByUserPreferencesServiceDTO::fromArray([
            'user_id'     => $user->id,
            'orderColumn' => 'invalid_column',
        ]);

        $this->expectException(ValidationException::class);
        $service->list($dto);
    }

    #[Test]
    public function it_passes_the_preferences_collection_to_repository_dto()
    {
        $user      = User::factory()->create();
        $training  = Training::factory()->create();
        $course    = Course::factory()->create(['training_id' => $training->id]);

        $preference = Preference::factory()->create(['user_id' => $user->id]);
        $preferences = new Collection([$preference]);

        $preferenceRepository = Mockery::mock(PreferenceRepositoryInterface::class);
        $preferenceRepository->shouldReceive('getPreferencesByUser')
            ->once()
            ->andReturn($preferences);

        $paginated = new LengthAwarePaginator([$course], 1, 10, 1);

        $coursesByUserPreferenceRepository = Mockery::mock(CoursesByUserPreferenceRepositoryInterface::class);
        $coursesByUserPreferenceRepository->shouldReceive('getCourses')
            ->once()
            ->withArgs(function ($dto) use ($preference) {
                return $dto->preferences instanceof Collection && $dto->preferences->count() === 1;
            })
            ->andReturn($paginated);

        $service = new CoursesByUserPreferenceService(
            $coursesByUserPreferenceRepository,
            new CoursesByUserPreferenceValidator(),
            $preferenceRepository
        );

        $dto = CoursesByUserPreferencesServiceDTO::fromArray(['user_id' => $user->id]);
        $service->list($dto);
    }
}
