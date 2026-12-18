<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\Preference\PreferenceRepositoryDTO;
use App\DTO\Repository\Preference\UserHasPreferenceRepositoryDTO;
use App\Models\Preference;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PreferenceRepositoryInterface
{
    public function create(PreferenceRepositoryDTO $dto): Preference;
    public function getPreferences(PreferenceRepositoryDTO $dto): LengthAwarePaginator|\Illuminate\Database\Eloquent\Collection;
    public function getPreferencesByUser(int $user_id): ?Collection;
    public function getPreferenceById(int $id): Preference;
    public function update(PreferenceRepositoryDTO $dto, Preference $preference): Preference;
    public function delete(Preference $preference): void;
    public function userHasPreferences(UserHasPreferenceRepositoryDTO $dto): bool;
    public function createBatch(array $preferences): Collection;
    public function getPreferenceByIdWithTrashed(int $id): Preference;
    public function restore(Preference $record): Preference;
}
