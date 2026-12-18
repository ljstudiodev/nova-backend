<?php

namespace App\Services\Contracts;

use App\DTO\Service\CountryServiceDTO;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface CountryServiceInterface
{
    public function getCountries(CountryServiceDTO $dtoService): Collection|LengthAwarePaginator;
}
