<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\Preference\PreferenceRepositoryDTO;
use App\DTO\Repository\Preference\UserHasPreferenceRepositoryDTO;
use App\Enums\OrderDirection;
use App\Models\Preference;
use App\Repositories\Contracts\PreferenceRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class PreferenceRepository implements PreferenceRepositoryInterface
{
    private Preference $preferenceModel;
    private const RELATIONS = ['user', 'entity'];
    /**
     * Create a new class instance.
     */
    public function __construct(Preference $preferenceModel)
    {
        $this->preferenceModel = $preferenceModel;
    }

    /**
     * @param PreferenceRepositoryDTO $dto
     * @return Preference
     */
    public function create(PreferenceRepositoryDTO $dto): Preference{
        return $this->preferenceModel
            ->create($dto->toArray())->load(self::RELATIONS);
    }

    /**
     * @param PreferenceRepositoryDTO $dto
     * @return LengthAwarePaginator
     */
    public function getPreferences(PreferenceRepositoryDTO $dto): LengthAwarePaginator|\Illuminate\Database\Eloquent\Collection{
        $query = $this->preferenceModel
            ->with(self::RELATIONS)
            ->when($dto->user_id, function ($query) use ($dto){
                if (is_array($dto->user_id)){
                    $query->whereIn("user_id", $dto->user_id);
                } else {
                    $query->where('user_id', $dto->user_id);
                }
            })
            ->when($dto->entity_id, function ($query) use ($dto){
                if (is_array($dto->entity_id)){
                    $query->whereIn("entity_id", $dto->entity_id);
                } else {
                    $query->where('entity_id', $dto->entity_id);
                }
            })
            ->when($dto->training_type, function ($query) use ($dto){
                if (is_array($dto->training_type)){
                    $query->whereIn("training_type", $dto->training_type);
                } else {
                    $query->where('training_type', $dto->training_type);
                }
            })
            ->when($dto->extras, function ($query) use ($dto){
                $query->where('extras', 'LIKE',  "%$dto->extras%");
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? OrderDirection::ASC->value);

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    /**
     * @param int $user_id
     * @return ?Collection
     */
    public function getPreferencesByUser(int $user_id): ?Collection
    {
        return $this->preferenceModel
            ->with(self::RELATIONS)
            ->where('user_id', $user_id)->get();
    }

    /**
     * @param int $id
     * @return Preference|null
     */
    public function getPreferenceById(int $id): Preference{
        return $this->preferenceModel
            ->with(self::RELATIONS)
            ->findOrFail($id);
    }

    /**
     * @param PreferenceRepositoryDTO $dto
     * @param Preference $preference
     * @return Preference
     */
    public function update(PreferenceRepositoryDTO $dto, Preference $preference): Preference{
        foreach ($dto->toUpdateArray() as $dbColumn => $dbValue) {
            $preference->{$dbColumn} = $dbValue;
        }
        $preference->save();
        return $preference->load(self::RELATIONS);
    }

    /**
     * @param Preference $preference
     * @return void
     */
    public function delete(Preference $preference): void{
        $preference->delete();
    }

    /**
     * @param UserHasPreferenceRepositoryDTO $dto
     * @return bool
     */
    public function userHasPreferences(UserHasPreferenceRepositoryDTO $dto): bool{
        return $this->preferenceModel->where('user_id', $dto->user_id)->exists();
    }

    /**
     * @param array $preferences
     * @return Collection
     */
    public function createBatch(array $preferences): Collection{
        $created = $this->preferenceModel->newCollection();
        foreach ($preferences as $preference) {
            $created->push($this->preferenceModel->create($preference));
        }
        return $created->load(self::RELATIONS);
    }

    /**
     * @param int $id
     * @return Preference
     */
    public function getPreferenceByIdWithTrashed(int $id): Preference
    {
        return $this->preferenceModel->withTrashed()->findOrFail($id);
    }

    /**
     * @param Preference $record
     * @return Preference
     */
    public function restore(Preference $record): Preference
    {
        $record->restore();

        return $this->getPreferenceById($record->id);
    }
}
