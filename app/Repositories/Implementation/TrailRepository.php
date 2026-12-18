<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\Trail\TrailCoursesRepositoryDTO;
use App\DTO\Repository\Trail\TrailRepositoryDTO;
use App\Models\Trail;
use App\Models\User;
use App\Repositories\Contracts\TrailRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class TrailRepository implements TrailRepositoryInterface
{
    private Trail $trailModel;
    private const RELATIONS = ['creator.roles', 'courses'];
    public function __construct(Trail $trailModel)
    {
        $this->trailModel = $trailModel;
    }

    public function getTrails(TrailRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->trailModel
            ->with(self::RELATIONS)
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'LIKE', "%$dto->name%");
            })
            ->when($dto->created_by, function ($query) use ($dto) {
                if (is_array($dto->created_by)) {
                    $query->whereIn('created_by', $dto->created_by);
                } else {
                    $query->where('created_by', $dto->created_by);
                }
            })
            ->when($dto->is_public !== null, function ($query) use ($dto) {
                $query->where('is_public', $dto->is_public);
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->when($dto->completed_at, function ($query) use ($dto){
                $query->whereBetween('completed_at', $dto->completed_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getTrailById(int $id): Trail
    {
        return $this->trailModel->with(self::RELATIONS)->findOrFail($id);
    }

    public function create(TrailRepositoryDTO $dto): Trail
    {
        return $this->trailModel->create($dto->toArray())->load(self::RELATIONS);
    }

    public function update(TrailRepositoryDTO $dto, Trail $trail): Trail
    {
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $trail->{$dbColumn} = $dbValue;
        }
        $trail->save();
        return $trail->load(self::RELATIONS);
    }

    public function delete(Trail $trail): void
    {
        $trail->delete();
    }

    public function syncTrailCourses(TrailCoursesRepositoryDTO $dto, Trail $trail): void
    {
        $trail->courses()->sync($dto->toArray());
    }

    /**
     * @param int $id
     * @return Trail
     */
    public function getTrailByIdWithTrashed(int $id): Trail
    {
        return $this->trailModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param Trail $record
     * @return Trail
     */
    public function restore(Trail $record): Trail
    {
        $record->restore();

        return $this->getTrailById($record->id);
    }
}
