<?php

namespace App\Http\Controllers\Implementation\Course;

use App\DTO\Service\Course\CourseServiceDTO;
use App\Http\Controllers\Controller;
use App\Http\Requests\Course\CourseCreateRequest;
use App\Http\Requests\Course\CourseDeleteRequest;
use App\Http\Requests\Course\CourseListRequest;
use App\Http\Requests\Course\CourseRestoreRequest;
use App\Http\Requests\Course\CourseShowRequest;
use App\Http\Requests\Course\CourseUpdateRequest;
use App\Http\Requests\Course\MostAcquiredCourseRequest;
use App\Http\Requests\Course\PublicCourseListRequest;
use App\Http\Requests\Course\PublicCourseShowRequest;
use App\Http\Requests\Course\PublicMostAcquiredCourseRequest;
use App\Http\Resources\CourseResource;
use App\Http\Resources\MostAcquiredCoursesResource;
use App\Http\Resources\PublicCourseResource;
use App\Services\Contracts\Course\CourseServiceInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CourseController extends Controller
{
    private CourseServiceInterface $courseService;

    public function __construct(CourseServiceInterface $courseService){
        $this->courseService = $courseService;
    }

    /**
     * @param CourseListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *      path="/api/courses/list",
     *      tags={"Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="List Courses",
     *      @OA\Parameter(
     *          name="name",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="string", example="CourseName")
     *      ),
     *      @OA\Parameter(
     *          name="training_id",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Parameter(
     *          name="price",
     *          in="query",
     *          required=false,
     *          @OA\Schema(type="integer", example=99)
     *      ),
     *      @OA\Parameter(
     *          name="tenant_id",
     *          in="query",
     *          required=false,
     *          description="Filters courses whose instructor belongs to the tenant. Overridden by the authenticated user's tenant_id for non-Admin/Developer roles",
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              type="array",
     *              @OA\Items(
     *                  @OA\Property(property="id", type="integer", example=1),
     *                  @OA\Property(property="name", type="string", example="CourseName"),
     *                  @OA\Property(property="course_dependency_id", type="integer", example=1),
     *                  @OA\Property(property="training_id", type="integer", example=1),
     *                  @OA\Property(property="price", type="integer", example=99)
     *              )
     *          )
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Malformed Request")
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="User Unauthorized")
     *          )
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Forbidden Access")
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     *  )
     */
    public function list(CourseListRequest $request): AnonymousResourceCollection
    {
        $this->validateHeaders($request);

        $validated = $request->validated();

        $dto = CourseServiceDTO::fromArray($validated);

        return CourseResource::collection($this->courseService->list($dto));
    }

    /**
     * @param PublicCourseListRequest $request
     * @return AnonymousResourceCollection
     * @OA\Get (
     *      path="/api/public/courses/list",
     *      tags={"Courses"},
     *      summary="List Active Courses (public)",
     *      description="No authentication required. Only active courses of default tenant instructors without customer are returned (is_active is forced to true). Rate limited per IP.",
     *      @OA\Parameter(name="name", in="query", required=false, @OA\Schema(type="string", example="CourseName")),
     *      @OA\Parameter(name="training_id", in="query", required=false, description="Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="course_dependency_id", in="query", required=false, description="Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="entity_id", in="query", required=false, description="Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="price", in="query", required=false, @OA\Schema(type="number", example=99)),
     *      @OA\Parameter(name="perPage", in="query", required=false, description="Between 1 and 50 (default 10)", @OA\Schema(type="integer", minimum=1, maximum=50, example=10)),
     *      @OA\Parameter(name="created_at[]", in="query", required=false, description="Creation date range [start, end]", @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date"), example={"2026-01-01","2026-01-31"})),
     *      @OA\Parameter(name="updated_at[]", in="query", required=false, description="Update date range [start, end]", @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date"), example={"2026-01-01","2026-01-31"})),
     *      @OA\Parameter(name="orderColumn", in="query", required=false, @OA\Schema(type="string", enum={"id","name","course_dependency_id","price","training_id","created_at","updated_at"})),
     *      @OA\Parameter(name="orderDirection", in="query", required=false, @OA\Schema(type="string", enum={"ASC","DESC"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="array", @OA\Items(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="CourseName"),
     *              @OA\Property(property="price", type="integer", example=99),
     *              @OA\Property(property="certificate_validity_months", type="integer", nullable=true, example=12),
     *              @OA\Property(property="thumbnail_path", type="string", nullable=true, example="https://storage.blob.core.windows.net/public/courses/1/thumbnail_2026-01-01-10-00-00.png"),
     *              @OA\Property(property="video_path", type="string", nullable=true, example="/blobServices/default/containers/uploads/blobs/courses/1/video_2026-01-01-10-00-00.mp4"),
     *              @OA\Property(property="dependency", type="object", nullable=true),
     *              @OA\Property(property="training", type="object"),
     *              @OA\Property(property="nodes", type="array", @OA\Items(type="object")),
     *              @OA\Property(property="lessons_count", type="integer", example=10),
     *              @OA\Property(property="created_by_name", type="string", nullable=true, example="John Doe"),
     *              @OA\Property(property="instructor_name", type="string", nullable=true, example="Jane Doe"),
     *              @OA\Property(property="supervisor_name", type="string", nullable=true, example="Jim Doe"),
     *              @OA\Property(property="created_at", type="string", example="01/01/2026 10:00:00"),
     *              @OA\Property(property="updated_at", type="string", example="01/01/2026 10:00:00")
     *          )),
     *          @OA\Property(property="links", type="object"),
     *          @OA\Property(property="meta", type="object")
     *      )),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=429, description="Too Many Requests", @OA\JsonContent(@OA\Property(property="message", type="string", example="Too Many Attempts."))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     *  )
     */
    public function publicList(PublicCourseListRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $dto = CourseServiceDTO::fromArray($request->validated());
        $courses = $this->courseService->list($dto);
        // PublicNodeResource lista as aulas de cada nó; carrega todas de uma vez (1 query, não 1 por nó).
        ($courses instanceof \Illuminate\Pagination\AbstractPaginator ? $courses->getCollection() : $courses)
            ->loadMissing(['nodes.lessons', 'dependency.instructor.tenant']);

        return PublicCourseResource::collection($courses);
    }

    /**
     * @param CourseListRequest $request
     * @param int $id
     * @return CourseResource
     * @OA\Get (
     *      path="/api/courses/{id}",
     *      tags={"Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="Show Course",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="CourseName"),
     *              @OA\Property(property="course_dependency_id", type="integer", example=1),
     *              @OA\Property(property="training_id", type="integer", example=1),
     *              @OA\Property(property="price", type="integer", example=99)
     *          )
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Malformed Request")
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="User Unauthorized")
     *          )
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Forbidden Access")
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     *  )
     */
    public function show(CourseShowRequest $request, int $id): CourseResource{
        $this->validateHeaders($request);
        $dto = CourseServiceDTO::fromArray($request->validated());
        return new CourseResource($this->courseService->show($dto, $id));
    }

    /**
     * @param PublicCourseShowRequest $request
     * @param int $id
     * @return PublicCourseResource
     * @OA\Get (
     *      path="/api/public/courses/{id}",
     *      tags={"Courses"},
     *      summary="Show Active Course (public)",
     *      description="No authentication required. Inactive courses and courses outside the global scope (instructor of another tenant or with customer) respond exactly like missing ones (404). Rate limited per IP.",
     *      @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=1)),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="object",
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="CourseName"),
     *              @OA\Property(property="price", type="integer", example=99),
     *              @OA\Property(property="certificate_validity_months", type="integer", nullable=true, example=12),
     *              @OA\Property(property="thumbnail_path", type="string", nullable=true, example="https://storage.blob.core.windows.net/public/courses/1/thumbnail_2026-01-01-10-00-00.png"),
     *              @OA\Property(property="video_path", type="string", nullable=true, example="/blobServices/default/containers/uploads/blobs/courses/1/video_2026-01-01-10-00-00.mp4"),
     *              @OA\Property(property="dependency", type="object", nullable=true),
     *              @OA\Property(property="training", type="object"),
     *              @OA\Property(property="nodes", type="array", @OA\Items(type="object")),
     *              @OA\Property(property="lessons_count", type="integer", example=10),
     *              @OA\Property(property="created_by_name", type="string", nullable=true, example="John Doe"),
     *              @OA\Property(property="instructor_name", type="string", nullable=true, example="Jane Doe"),
     *              @OA\Property(property="supervisor_name", type="string", nullable=true, example="Jim Doe"),
     *              @OA\Property(property="created_at", type="string", example="01/01/2026 10:00:00"),
     *              @OA\Property(property="updated_at", type="string", example="01/01/2026 10:00:00")
     *          )
     *      )),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=404, description="Not Found (missing, inactive or non-numeric id)", @OA\JsonContent(@OA\Property(property="message", type="string", example="Not Found"))),
     *      @OA\Response(response=429, description="Too Many Requests", @OA\JsonContent(@OA\Property(property="message", type="string", example="Too Many Attempts."))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     *  )
     */
    public function publicShow(PublicCourseShowRequest $request, int $id): PublicCourseResource{
        $this->validateHeaders($request);
        $dto = CourseServiceDTO::fromArray($request->validated());
        return new PublicCourseResource($this->courseService->show($dto, $id)->loadMissing(['nodes.lessons', 'dependency.instructor.tenant']));
    }

    /**
     * @OA\Get(
     *      path="/api/courses/most-acquired-courses",
     *      tags={"Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="Get Most Acquired Courses",
     *      @OA\Parameter(name="time_range", in="query", required=true, @OA\Schema(type="string", enum={"day","week","month"}, example="month")),
     *      @OA\Parameter(name="perPage", in="query", required=false, @OA\Schema(type="integer", example=10)),
     *      @OA\Parameter(name="supervisor_id", in="query", required=false, description="Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="entity_id", in="query", required=false, description="Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="instructor_id", in="query", required=false, description="Integer or array of integers. Forced to the authenticated user's id for Trainers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="created_by", in="query", required=false, description="Integer or array of integers. Admin/Developer only (prohibited for other roles)", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="tenant_id", in="query", required=false, description="Overridden by the authenticated user's tenant_id for non-Admin/Developer roles", @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="customer_id", in="query", required=false, description="Overridden by the authenticated user's customer_id for non-Admin/Developer roles", @OA\Schema(type="integer", example=1)),
     *      @OA\Parameter(name="created_at[]", in="query", required=false, description="Acquisition date range [start, end]", @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date"), example={"2026-01-01","2026-01-31"})),
     *      @OA\Parameter(name="updated_at[]", in="query", required=false, description="Acquisition update date range [start, end]", @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date"), example={"2026-01-01","2026-01-31"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="array", @OA\Items(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="Sales 101"),
     *              @OA\Property(property="thumbnail_path", type="string", nullable=true, description="Public URL of the course thumbnail, null when it has none", example="https://storage.blob.core.windows.net/public/courses/1/thumbnail_2026-01-01-10-00-00.png"),
     *              @OA\Property(property="courses_acquired", type="integer", example=150)
     *          ))
     *      )),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=401, description="Unauthorized", @OA\JsonContent(@OA\Property(property="message", type="string", example="User Unauthorized"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function getMostAcquiredCourses(MostAcquiredCourseRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();
        $dto = CourseServiceDTO::fromArray($validated);
        return MostAcquiredCoursesResource::collection($this->courseService->getMostAcquiredCourses($dto));
    }

    /**
     * @OA\Get(
     *      path="/api/public/courses/most-acquired-courses",
     *      tags={"Courses"},
     *      summary="Get Most Acquired Active Courses (public)",
     *      description="No authentication required. Only active courses of default tenant instructors without customer are ranked. tenant_id and customer_id are ignored. Rate limited per IP.",
     *      @OA\Parameter(name="time_range", in="query", required=true, @OA\Schema(type="string", enum={"day","week","month"}, example="month")),
     *      @OA\Parameter(name="perPage", in="query", required=false, description="Between 1 and 50", @OA\Schema(type="integer", minimum=1, maximum=50, example=10)),
     *      @OA\Parameter(name="supervisor_id", in="query", required=false, description="Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="entity_id", in="query", required=false, description="Integer or array of integers", @OA\Schema(oneOf={@OA\Schema(type="integer"), @OA\Schema(type="array", @OA\Items(type="integer"))}, example=1)),
     *      @OA\Parameter(name="created_at[]", in="query", required=false, description="Acquisition date range [start, end]", @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date"), example={"2026-01-01","2026-01-31"})),
     *      @OA\Parameter(name="updated_at[]", in="query", required=false, description="Acquisition update date range [start, end]", @OA\Schema(type="array", minItems=2, maxItems=2, @OA\Items(type="string", format="date"), example={"2026-01-01","2026-01-31"})),
     *      @OA\Response(response=200, description="Success", @OA\JsonContent(
     *          @OA\Property(property="data", type="array", @OA\Items(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="Sales 101"),
     *              @OA\Property(property="thumbnail_path", type="string", nullable=true, description="Public URL of the course thumbnail, null when it has none", example="https://storage.blob.core.windows.net/public/courses/1/thumbnail_2026-01-01-10-00-00.png"),
     *              @OA\Property(property="courses_acquired", type="integer", example=150)
     *          ))
     *      )),
     *      @OA\Response(response=400, description="Bad Request", @OA\JsonContent(@OA\Property(property="message", type="string", example="Malformed Request"))),
     *      @OA\Response(response=422, description="Validation Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Validation failed"))),
     *      @OA\Response(response=429, description="Too Many Requests", @OA\JsonContent(@OA\Property(property="message", type="string", example="Too Many Attempts."))),
     *      @OA\Response(response=500, description="Internal Server Error", @OA\JsonContent(@OA\Property(property="message", type="string", example="Internal Server Error")))
     * )
     */
    public function publicGetMostAcquiredCourses(PublicMostAcquiredCourseRequest $request): AnonymousResourceCollection{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();
        $dto = CourseServiceDTO::fromArray($validated);
        return MostAcquiredCoursesResource::collection($this->courseService->getMostAcquiredCourses($dto));
    }

    /**
     * @param CourseCreateRequest $request
     * @return CourseResource
     * @OA\Post (
     *      path="/api/courses/create",
     *      tags={"Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="Create Course",
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              required={"name", "training_id", "price"},
     *              @OA\Property(property="name", type="string", example="CourseName"),
     *              @OA\Property(property="training_id", type="integer", example=1),
     *              @OA\Property(property="course_dependency_id", type="integer", example=1),
     *              @OA\Property(property="price", type="integer", example=99)
     *          )
     *      ),
     *      @OA\Response(
     *          response=201,
     *          description="Created",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="CourseName"),
     *              @OA\Property(property="training_id", type="integer", example=1),
     *              @OA\Property(property="course_dependency_id", type="integer", example=1),
     *              @OA\Property(property="price", type="integer", example=99)
     *          )
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Malformed Request")
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="User Unauthorized")
     *          )
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Forbidden Access")
     *          )
     *      ),
     *      @OA\Response(
     *          response=422,
     *          description="Validation Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Validation failed")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     *  )
     */
    public function create(CourseCreateRequest $request): CourseResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();
        $dto = CourseServiceDTO::fromArray($validated);

        return new CourseResource($this->courseService->create($dto));
    }

    /**
     * @param CourseUpdateRequest $request
     * @param int $id
     * @return CourseResource
     * @OA\Patch (
     *      path="/api/courses/{id}",
     *      tags={"Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="Update Course",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\RequestBody(
     *          required=true,
     *          @OA\JsonContent(
     *              @OA\Property(property="name", type="string", example="CourseName"),
     *              @OA\Property(property="course_dependency_id", type="integer", example=1),
     *              @OA\Property(property="training_id", type="integer", example=1),
     *              @OA\Property(property="price", type="integer", example=99),
     *              @OA\Property(property="remove_thumbnail", type="boolean", description="true removes the current thumbnail (the blob is deleted and the column is cleared by the Azure webhook). The thumbnail is only set through the upload flow. Omit or send false to keep it.", example=false),
     *              @OA\Property(property="remove_video_intro", type="boolean", description="true removes the current intro video (the blob is deleted and the video_path column is cleared by the Azure webhook). The video is only set through the upload flow. Omit or send false to keep it.", example=false)
     *          )
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="CourseName"),
     *              @OA\Property(property="course_dependency_id", type="integer", example=1),
     *              @OA\Property(property="training_id", type="integer", example=1),
     *              @OA\Property(property="price", type="integer", example=99)
     *          )
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Malformed Request")
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="User Unauthorized")
     *          )
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Forbidden Access")
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
     *          )
     *      ),
     *      @OA\Response(
     *          response=422,
     *          description="Validation Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Validation failed")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     *  )
     */
    public function update(CourseUpdateRequest $request, int $id): CourseResource{
        $this->validateHeaders($request);
        $this->validateNonEmptyBody($request);

        $validated = $request->validated();

        $dto = CourseServiceDTO::fromArray($validated);

        return new CourseResource($this->courseService->update($dto, $id));
    }

    /**
     * @param CourseDeleteRequest $request
     * @param int $id
     * @return JsonResponse
     * @OA\Delete(
     *      path="/api/courses/{id}",
     *      tags={"Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="Delete Course",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=204,
     *          description="No Content"
     *      ),
     *      @OA\Response(
     *          response=400,
     *          description="Bad Request",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Malformed Request")
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="User Unauthorized")
     *          )
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Forbidden Access")
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     *  )
     */
    public function delete(CourseDeleteRequest $request, int $id): JsonResponse{
        $this->validateHeaders($request);
        $this->courseService->delete($id);

        return response()->json(['message' => 'Delete Success'], 204);
    }

    /**
     * @param CourseRestoreRequest $request
     * @param int $id
     * @return CourseResource
     * @OA\Post(
     *      path="/api/courses/{id}/restore",
     *      tags={"Courses"},
     *      security={{"bearerAuth":{}}},
     *      summary="Restore Course",
     *      @OA\Parameter(
     *          name="id",
     *          in="path",
     *          required=true,
     *          @OA\Schema(type="integer", example=1)
     *      ),
     *      @OA\Response(
     *          response=200,
     *          description="Success",
     *          @OA\JsonContent(
     *              @OA\Property(property="id", type="integer", example=1),
     *              @OA\Property(property="name", type="string", example="CourseName"),
     *              @OA\Property(property="course_dependency_id", type="integer", example=1),
     *              @OA\Property(property="training_id", type="integer", example=1),
     *              @OA\Property(property="price", type="integer", example=99)
     *          )
     *      ),
     *      @OA\Response(
     *          response=401,
     *          description="Unauthorized",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="User Unauthorized")
     *          )
     *      ),
     *      @OA\Response(
     *          response=403,
     *          description="Forbidden",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Forbidden Access")
     *          )
     *      ),
     *      @OA\Response(
     *          response=404,
     *          description="Not Found",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Not Found")
     *          )
     *      ),
     *      @OA\Response(
     *          response=409,
     *          description="Conflict (course is not deleted or its training is deleted)",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Course 1 is not deleted.")
     *          )
     *      ),
     *      @OA\Response(
     *          response=500,
     *          description="Internal Server Error",
     *          @OA\JsonContent(
     *              @OA\Property(property="message", type="string", example="Internal Server Error")
     *          )
     *      )
     *  )
     */
    public function restore(CourseRestoreRequest $request, int $id): CourseResource{
        $this->validateHeaders($request);

        return new CourseResource($this->courseService->restore($id));
    }
}
