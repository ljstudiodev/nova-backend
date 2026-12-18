<?php

namespace App\Repositories\Implementation;

use App\DTO\Repository\ApiExceptionRepositoryDTO;
use App\Models\ApiException;
use App\Repositories\Contracts\ApiExceptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ApiExceptionRepository implements ApiExceptionRepositoryInterface
{
    private ApiException $model;
    private const RELATIONS = ['user'];

    public function __construct(ApiException $apiException){
        $this->model = $apiException;
    }

    public function createApiException(ApiExceptionRepositoryDTO $dto) : ApiException{
        return $this->model->create($dto->toArray())->load(self::RELATIONS);
    }

    public function list(ApiExceptionRepositoryDTO $dto): LengthAwarePaginator|Collection
    {
        $query = $this->model
            ->with(self::RELATIONS)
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
}
