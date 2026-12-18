<?php

namespace App\Services\Contracts;

use App\DTO\Service\Preference\PreferenceBatchServiceDTO;
use App\DTO\Service\Preference\PreferenceServiceDTO;
use App\Models\Preference;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface PreferenceServiceInterface
{
    public function list(PreferenceServiceDTO $dtoService): \Illuminate\Database\Eloquent\Collection|LengthAwarePaginator;
    public function show(int $id): Preference;
    public function create(PreferenceServiceDTO $dtoService): Preference;
    public function update(PreferenceServiceDTO $dtoService, int $id): Preference;
    public function delete(int $id): void;
    public function createBatch(PreferenceBatchServiceDTO $dto): Collection;
    public function restore(int $id): Preference;
}
