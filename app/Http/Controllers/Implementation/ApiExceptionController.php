<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\ApiExceptionServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\ApiException\ApiExceptionListRequest;
use App\Http\Resources\ApiExceptionResource;
use App\Services\Contracts\ApiExceptionServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ApiExceptionController extends Controller
{
    private ApiExceptionServiceInterface $service;
    public function __construct(ApiExceptionServiceInterface $service){
        $this->service = $service;
    }

    public function list(ApiExceptionListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = ApiExceptionServiceDTO::fromArray($request->validated());
        return ApiExceptionResource::collection($this->service->list($dto));
    }
}
