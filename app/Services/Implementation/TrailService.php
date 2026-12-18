<?php

namespace App\Services\Implementation;

use App\DTO\Repository\Trail\TrailCoursesRepositoryDTO;
use App\DTO\Repository\Trail\TrailRepositoryDTO;
use App\DTO\Service\TrailServiceDTO;
use App\Enums\AchievementMetrics;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Events\UserAchievementMetricCheckEvent;
use App\Models\Trail;
use App\Models\User;
use App\Repositories\Contracts\TrailRepositoryInterface;
use App\Services\Contracts\TrailServiceInterface;
use App\Validators\TrailValidator;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class TrailService implements TrailServiceInterface
{
    private TrailRepositoryInterface $trailRepository;
    private TrailValidator $trailValidator;
    public function __construct(TrailRepositoryInterface $trailRepository, TrailValidator $trailValidator)
    {
        $this->trailRepository = $trailRepository;
        $this->trailValidator = $trailValidator;
    }

    public function list(TrailServiceDTO $dtoService): \Illuminate\Database\Eloquent\Collection|LengthAwarePaginator
    {
        $this->trailValidator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = TrailRepositoryDTO::fromArray($dtoService->toArray());
        return $this->trailRepository->getTrails($dtoRepository);
    }

    public function show(int $id): Trail
    {
        return $this->trailRepository->getTrailById($id);
    }

    public function create(TrailServiceDTO $dtoService): Trail
    {
        $this->trailValidator->validate(CrudRules::CREATE, $dtoService);

        return DB::transaction(function () use ($dtoService) {
            $trail = $this->trailRepository->create(TrailRepositoryDTO::fromArray($dtoService->toArray()));

            if (!empty($dtoService->courses)){
                $this->trailRepository->syncTrailCourses(TrailCoursesRepositoryDTO::fromArray($dtoService->courses), $trail);
            }

            return $trail;
        });
    }

    public function update(TrailServiceDTO $dtoService, int $id): Trail
    {
        $this->trailValidator->validate(CrudRules::UPDATE, $dtoService, $id);
        return DB::transaction(function () use ($dtoService, $id) {
            $trail = $this->trailRepository->getTrailById($id);
            $this->trailRepository->update(TrailRepositoryDTO::fromArray($dtoService->toUpdateArray()), $trail);

            if ($dtoService->courses !== null){
                $this->trailRepository->syncTrailCourses(TrailCoursesRepositoryDTO::fromArray($dtoService->courses), $trail);
            }

            return $trail;
        });
    }

    public function delete(int $id): void
    {
        $this->trailRepository->delete($this->trailRepository->getTrailById($id));
    }

    public function setTrailCompleted(\Illuminate\Database\Eloquent\Collection $trails, Collection $completeIds): void
    {
        foreach ($trails as $trail){
            if ($trail->courses->isEmpty()){
                continue;
            }

            $isFullyCompleted = $trail->courses->pluck('id')
                ->diff($completeIds)
                ->isEmpty();

            if ($isFullyCompleted){
                $this->trailRepository->update(TrailRepositoryDTO::fromArray([
                    'completed_at' => Carbon::now()->format('Y-m-d H:i:s'),
                ]), $trail);

                UserAchievementMetricCheckEvent::dispatch([
                    'user_id' => $trail->created_by,
                    'metric' => AchievementMetrics::TRAILS_COMPLETED
                ]);
            }
        }

    }

    /**
     * @param int $id
     * @return Trail
     * @throws ConflictHttpException
     */
    public function restore(int $id): Trail
    {
        $record = $this->trailRepository->getTrailByIdWithTrashed($id);

        if (!$record->trashed()) {
            throw new ConflictHttpException("Trail $id is not deleted.");
        }

        if ($record->creator()->withTrashed()->first()?->trashed()) {
            throw new ConflictHttpException("Creator of Trail $id is deleted. Restore the user first.");
        }

        return $this->trailRepository->restore($record);
    }
}
