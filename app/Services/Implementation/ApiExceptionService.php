<?php

namespace App\Services\Implementation;

use App\DTO\Repository\ApiExceptionRepositoryDTO;
use App\DTO\Service\ApiExceptionServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Repositories\Contracts\ApiExceptionRepositoryInterface;
use App\Services\Contracts\ApiExceptionServiceInterface;
use App\Validators\ApiExceptionValidator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ApiExceptionService implements ApiExceptionServiceInterface
{
    private ApiExceptionRepositoryInterface $repository;
    private ApiExceptionValidator $validator;
    public function __construct(ApiExceptionRepositoryInterface $repository, ApiExceptionValidator $validator)
    {
        $this->repository = $repository;
        $this->validator = $validator;
    }

    public function list(ApiExceptionServiceDTO $dtoService): LengthAwarePaginator|Collection{
        $this->validator->validate(CrudRules::GET, $dtoService);
        return $this->repository->list(ApiExceptionRepositoryDTO::fromArray($dtoService->toArray()));
    }
}
