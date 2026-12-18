<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\CountryRepositoryDTO;
use App\Models\Country;
use App\Repositories\Contracts\CountryRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CountryRepository implements CountryRepositoryInterface
{
    private Country $countryModel;
    public function __construct(Country $country){
        $this->countryModel = $country;
    }

    public function getCountries(CountryRepositoryDTO $dto): Collection|LengthAwarePaginator
    {
        $query = $this->countryModel
            ->when($dto->name, function ($query) use ($dto) {
                $query->where('name', 'LIKE', "%{$dto->name}%");
            })
            ->when($dto->created_at, function ($query) use ($dto){
                $query->whereBetween('created_at', $dto->created_at);
            })
            ->when($dto->updated_at, function ($query) use ($dto){
                $query->whereBetween('updated_at', $dto->updated_at);
            })
            ->orderBy($dto->orderColumn ?? 'id', $dto->orderDirection->value ?? 'ASC');

        return $dto->perPage == 'all'
            ? $query->get()
            : $query->paginate($dto->perPage ?? 10);
    }

    public function getCountryById(int $id): Country
    {
        return $this->countryModel->findOrFail($id);
    }
}
