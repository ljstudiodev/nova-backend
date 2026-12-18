<?php

namespace App\Services\Implementation;

use App\DTO\Repository\ActivityRepositoryDTO;
use App\DTO\Service\ActivityServiceDTO;
use App\Enums\AchievementMetrics;
use App\Enums\ActivityTypes;
use App\Enums\DeviceTypes;
use App\Enums\RulesToValidators\CrudRules;
use App\Events\UserAchievementMetricCheckEvent;
use App\Repositories\Contracts\ActivityRepositoryInterface;
use App\Services\Contracts\ActivityServiceInterface;
use App\Validators\ActivityValidator;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ActivityService implements ActivityServiceInterface
{
    private ActivityRepositoryInterface $activityRepository;
    private ActivityValidator $activityValidator;
    public function __construct(ActivityRepositoryInterface $activityRepository, ActivityValidator $activityValidator)
    {
        $this->activityRepository = $activityRepository;
        $this->activityValidator = $activityValidator;
    }

    public function list(ActivityServiceDTO $dtoService): Collection|LengthAwarePaginator
    {
        $this->activityValidator->validate(CrudRules::GET, $dtoService);

        $dtoServiceArray = $dtoService->toArray();
        $dtoServiceArray['device_type'] = $this->getDeviceType($dtoService);

        $dtoRepository = ActivityRepositoryDTO::fromArray($dtoServiceArray);
        return $this->activityRepository->getActivities($dtoRepository);
    }

    public function create(ActivityServiceDTO $dtoService): void
    {
        $this->activityValidator->validate(CrudRules::CREATE, $dtoService);

        $dtoServiceArray = $dtoService->toArray();
        $dtoServiceArray['device_type'] = $this->getDeviceType($dtoService);

        $dtoRepository = ActivityRepositoryDTO::fromArray($dtoServiceArray);

        $activity = $this->activityRepository->create($dtoRepository);

        if ($dtoRepository->user_progress_id && $dtoRepository->activity_type !== ActivityTypes::DELETE->value){
            UserAchievementMetricCheckEvent::dispatch([
                'user_id' => $activity->user_progress->user_id,
                'metric' => AchievementMetrics::VIDEO_ACTIVE_DAYS
            ]);
        }
    }

    private function getDeviceType(ActivityServiceDTO $dtoService): string{
        $deviceTypesArray = [
            DeviceTypes::DESKTOP->value => $dtoService->is_desktop,
            DeviceTypes::MOBILE->value => $dtoService->is_mobile,
            DeviceTypes::TABLET->value => $dtoService->is_tablet,
            DeviceTypes::ROBOT->value => $dtoService->is_robot,
        ];

        return array_search(true, $deviceTypesArray) ?: DeviceTypes::SYSTEM->value;
    }
}
