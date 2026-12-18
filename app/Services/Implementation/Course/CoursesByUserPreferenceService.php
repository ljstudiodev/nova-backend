<?php

namespace App\Services\Implementation\Course;

use App\DTO\Repository\Course\CoursesByUserPreferencesRepositoryDTO;
use App\DTO\Service\Course\CoursesByUserPreferencesServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Repositories\Contracts\Course\CoursesByUserPreferenceRepositoryInterface;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use App\Services\Contracts\Course\CoursesByUserPreferenceServiceInterface;
use App\Validators\Course\CoursesByUserPreferenceValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class CoursesByUserPreferenceService implements CoursesByUserPreferenceServiceInterface
{
    private CoursesByUserPreferenceRepositoryInterface $coursesByUserPreferenceRepository;
    private PreferenceRepositoryInterface $preferenceRepository;
    private CoursesByUserPreferenceValidator $coursesByUserPreferenceValidator;
    public function __construct(
        CoursesByUserPreferenceRepositoryInterface $coursesByUserPreferenceService,
        CoursesByUserPreferenceValidator $coursesByUserPreferenceValidator,
        PreferenceRepositoryInterface $preferenceRepository,
    )
    {
        $this->coursesByUserPreferenceRepository = $coursesByUserPreferenceService;
        $this->coursesByUserPreferenceValidator = $coursesByUserPreferenceValidator;
        $this->preferenceRepository = $preferenceRepository;
    }

    public function list(CoursesByUserPreferencesServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->coursesByUserPreferenceValidator->validate(CrudRules::GET, $dtoService);
        $preferences = $this->preferenceRepository->getPreferencesByUser($dtoService->user_id);

        if ($preferences->isEmpty()) {
            throw ValidationException::withMessages([
                'preferences' => [__('validation.required', ['attribute' => 'preferences'])],
            ]);
        }

        $dtoServiceArray = $dtoService->toArray();
        $dtoServiceArray['preferences'] = $preferences;

        $dtoRepository = CoursesByUserPreferencesRepositoryDTO::fromArray($dtoServiceArray);
        return $this->coursesByUserPreferenceRepository->getCourses($dtoRepository);
    }
}
