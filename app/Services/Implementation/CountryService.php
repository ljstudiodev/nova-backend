<?php

namespace App\Services\Implementation;

use App\DTO\Repository\CountryRepositoryDTO;
use App\DTO\Service\CountryServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Repositories\Contracts\CountryRepositoryInterface;
use App\Services\Contracts\CountryServiceInterface;
use App\Validators\CountryValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class CountryService implements CountryServiceInterface
{
    private CountryRepositoryInterface $repository;
    private CountryValidator $validator;
    public function __construct(CountryRepositoryInterface $repository, CountryValidator $validator)
    {
        $this->repository = $repository;
        $this->validator = $validator;
    }

    public function getCountries(CountryServiceDTO $dtoService): Collection|LengthAwarePaginator{
        $this->validator->validate(CrudRules::GET, $dtoService);
        $dtoRepository = CountryRepositoryDTO::fromArray($dtoService->toArray());
        return $this->repository->getCountries($dtoRepository);
    }
}
