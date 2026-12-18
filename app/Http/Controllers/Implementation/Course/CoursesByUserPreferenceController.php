<?php

namespace App\Http\Controllers\Implementation\Course;

use App\DTO\Service\Course\CoursesByUserPreferencesServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Course\CoursesByUserPreferencesRequest;
use App\Http\Resources\CourseResource;
use App\Services\Contracts\Course\CoursesByUserPreferenceServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CoursesByUserPreferenceController extends Controller
{
    private CoursesByUserPreferenceServiceInterface $coursesByUserPreferenceService;
    public function __construct(CoursesByUserPreferenceServiceInterface $coursesByUserPreferenceService){
        $this->coursesByUserPreferenceService = $coursesByUserPreferenceService;
    }

    /**
     * @OA\Get(
     *      path="/api/courses/by-user-preferences",
     *      tags={"Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Courses by User Preferences",
     *      @OA\Parameter(name="user_id", in="query", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"id","name","price","created_at","updated_at"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="id", type="integer", example=1),
     *          @OA\Property(property="name", type="string", example="Sales 101"),
     *          @OA\Property(property="price", type="integer", example=99)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function list(CoursesByUserPreferencesRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $dto = CoursesByUserPreferencesServiceDTO::fromArray($request->validated());
        return CourseResource::collection($this->coursesByUserPreferenceService->list($dto));
    }
}
