<?php

namespace App\Http\Controllers\Implementation;

use App\DTO\Service\CountryServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Country\CountryListRequest;
use App\Http\Resources\CountryResource;
use App\Services\Contracts\CountryServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CountryController extends Controller
{
    private CountryServiceInterface $countryService;
    public function __construct(CountryServiceInterface $countryService){
        $this->countryService = $countryService;
    }

    /**
     * @param CountryListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *     path="/api/countries",
     *     tags={"Countries"},
     *     summary="List Countries (public, no authentication)",
     *     @OA\Parameter(
     *         name="name",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", example="Brazil")
     *     ),
     *     @OA\Parameter(
     *         name="perPage",
     *         in="query",
     *         required=false,
     *         description="Positive integer or 'all'",
     *         @OA\Schema(type="string", example="10")
     *     ),
     *     @OA\Parameter(
     *         name="created_at[]",
     *         in="query",
     *         required=false,
     *         description="Date range: [start, end]",
     *         @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date", example="2025-01-01"))
     *     ),
     *     @OA\Parameter(
     *         name="updated_at[]",
     *         in="query",
     *         required=false,
     *         description="Date range: [start, end]",
     *         @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date", example="2025-01-01"))
     *     ),
     *     @OA\Parameter(
     *         name="orderColumn",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", enum={"name"})
     *     ),
     *     @OA\Parameter(
     *         name="orderDirection",
     *         in="query",
     *         required=false,
     *         @OA\Schema(type="string", enum={"ASC","DESC"})
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Success",
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="Brazil"),
     *                 @OA\Property(property="created_at", type="string", example="30/10/2025 18:46:20"),
     *                 @OA\Property(property="updated_at", type="string", example="30/10/2025 18:46:20")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad Request",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Malformed Request")
     *         )
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="The given data was invalid.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Internal Server Error",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Internal Server Error")
     *         )
     *     )
     * )
     */
    public function getCountries(CountryListRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);
        $dto = CountryServiceDTO::fromArray($request->validated());
        return CountryResource::collection($this->countryService->getCountries($dto));
    }
}
