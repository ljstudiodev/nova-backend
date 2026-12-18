<?php

namespace App\Http\Controllers\Implementation\User;

use App\DTO\Service\User\UserCoursesServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserCoursesRequest;
use App\Http\Requests\User\UserCoursesTrainingsRequest;
use App\Http\Resources\UserCourseResource;
use App\Http\Resources\UserCoursesTrainingResource;
use App\Services\Contracts\User\UserCourseServiceInterface;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserCoursesController extends Controller
{
    private UserCourseServiceInterface $userCourseService;
    public function __construct(UserCourseServiceInterface $userCourseService){
        $this->userCourseService = $userCourseService;
    }
    /**
     * @OA\Get(
     *      path="/api/users/{id}/trainings",
     *      tags={"User Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get User Courses grouped by Training",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"user_id","training_id","training_name","course_id","course_name","course_price"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="training_id", type="integer", example=1),
     *          @OA\Property(property="training_name", type="string", example="Sales Training"),
     *          @OA\Property(property="courses", type="array", @OA\Items(
     *              @OA\Property(property="course_id", type="integer", example=1),
     *              @OA\Property(property="course_name", type="string", example="Sales 101"),
     *              @OA\Property(property="thumbnail_path", type="string", nullable=true, description="Public URL of the course thumbnail, null when it has none", example="https://storage.blob.core.windows.net/public/courses/1/thumbnail_2026-01-01-10-00-00.png"),
     *              @OA\Property(property="course_price", type="integer", example=99)
     *          ))
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=403, description="Forbidden", @OA\JsonContent(@OA\Property(property="message", type="string", example="Forbidden Access"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getUserCoursesTrainings(UserCoursesTrainingsRequest $request, int $id): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $validated = $request->validated();
        $dto = UserCoursesServiceDTO::fromArray($validated);

        return UserCoursesTrainingResource::collection($this->userCourseService->getUserCoursesTrainings($dto, $id));
    }

    /**
     * @OA\Get(
     *      path="/api/users/{id}/courses",
     *      tags={"User Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get User Courses",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="course_id", in="query", required=false, @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=15)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(
     *          @OA\Property(property="course_id", type="integer", example=1),
     *          @OA\Property(property="course_name", type="string", example="Sales 101"),
     *          @OA\Property(property="thumbnail_path", type="string", nullable=true, description="Public URL of the course thumbnail, null when it has none", example="https://storage.blob.core.windows.net/public/courses/1/thumbnail_2026-01-01-10-00-00.png"),
     *          @OA\Property(property="completed_at", type="string", format="date-time", nullable=true, example=null)
     *      ))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=404, description="Not Found", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getUserCourses(UserCoursesRequest $request, int $id): AnonymousResourceCollection{
        $this->validateHeaders($request);

        $validated = $request->validated();
        $dto = UserCoursesServiceDTO::fromArray($validated);

        return UserCourseResource::collection($this->userCourseService->getUserCourses($dto, $id));
    }

}
