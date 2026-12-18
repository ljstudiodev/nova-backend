<?php

namespace App\Repositories\Contracts;

use App\DTO\Repository\CountryRepositoryDTO;
use App\Models\Country;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CountryRepositoryInterface
{
    public function getCountryById(int $id): Country;
    public function getCountries(CountryRepositoryDTO $dto): Collection|LengthAwarePaginator;
}
