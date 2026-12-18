<?php

namespace Repository;

use App\DTO\Repository\DashboardRepositoryDTO;
use App\DTO\Response\Dashboard\DashboardStatsDTO;
use App\DTO\Response\Dashboard\EnrollmentByMonthDTO;
use App\DTO\Response\Dashboard\MostCompletedCourseDTO;
use App\DTO\Response\Dashboard\UserActivityByMonthDTO;
use App\Models\Course;
use App\Models\Customer;
use App\Models\ExamAttempt;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\Tenant;
use App\Models\User;
use App\Repositories\Implementation\DashboardRepository;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardRepositoryTest extends TestCase
{
    private DashboardRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = app()->make(DashboardRepository::class);
    }

    private function noFilters(): DashboardRepositoryDTO
    {
        return DashboardRepositoryDTO::fromArray([]);
    }

    // ---- Baseline behaviour (no filters) --------------------------------

    #[Test]
    public function it_returns_stats_dto()
    {
        $result = $this->repository->getStats($this->noFilters());

        $this->assertInstanceOf(DashboardStatsDTO::class, $result);
    }

    #[Test]
    public function it_counts_total_users()
    {
        User::factory()->count(5)->create();

        $result = $this->repository->getStats($this->noFilters());

        $this->assertGreaterThanOrEqual(5, $result->total_users);
    }

    #[Test]
    public function it_counts_total_courses()
    {
        Course::factory()->count(3)->create();

        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(3, $result->total_courses);
    }

    #[Test]
    public function it_counts_total_nodes()
    {
        $course = Course::factory()->create();
        Node::factory()->count(4)->create(['course_id' => $course->id]);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(4, $result->total_nodes);
    }

    #[Test]
    public function it_counts_total_lessons()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        Lesson::factory()->count(5)->create(['node_id' => $node->id]);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(5, $result->total_lessons);
    }

    #[Test]
    public function it_counts_total_tenants_when_no_filters_are_applied()
    {
        Tenant::factory()->count(2)->create();

        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(2, $result->total_tenants);
    }

    #[Test]
    public function it_calculates_average_lessons_per_course()
    {
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();
        $node1 = Node::factory()->create(['course_id' => $course1->id]);
        $node2 = Node::factory()->create(['course_id' => $course2->id]);
        Lesson::factory()->count(4)->create(['node_id' => $node1->id]);
        Lesson::factory()->count(6)->create(['node_id' => $node2->id]);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(5.0, $result->average_lessons_per_course);
    }

    #[Test]
    public function it_returns_zero_average_when_no_courses()
    {
        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(0, $result->average_lessons_per_course);
    }

    #[Test]
    public function it_counts_students_by_role()
    {
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'api']);
        $user = User::factory()->create();
        $user->roles()->attach($studentRole);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertGreaterThanOrEqual(1, $result->total_students);
    }

    #[Test]
    public function it_counts_trainers_by_role()
    {
        $trainerRole = Role::firstOrCreate(['name' => 'Trainer', 'guard_name' => 'api']);
        $user = User::factory()->create();
        $user->roles()->attach($trainerRole);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertGreaterThanOrEqual(1, $result->total_trainers);
    }

    #[Test]
    public function it_counts_managers_by_role()
    {
        $managerRole = Role::firstOrCreate(['name' => 'Manager', 'guard_name' => 'api']);
        $user = User::factory()->create();
        $user->roles()->attach($managerRole);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertGreaterThanOrEqual(1, $result->total_managers);
    }

    #[Test]
    public function it_counts_total_enrollments()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertGreaterThanOrEqual(1, $result->total_enrollments);
    }

    #[Test]
    public function it_calculates_completion_rate()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $course1 = Course::factory()->create();
        $course2 = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user1->id,
            'course_id' => $course1->id,
            'completed_at' => now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_has_courses')->insert([
            'user_id' => $user2->id,
            'course_id' => $course2->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(50.0, $result->completion_rate);
    }

    #[Test]
    public function it_returns_zero_completion_rate_when_no_enrollments()
    {
        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(0, $result->completion_rate);
    }

    #[Test]
    public function it_counts_total_exams()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);

        DB::table('exams')->insert([
            'name' => 'Exam 1',
            'description' => 'Description',
            'created_by' => $user->id,
            'node_id' => $node->id,
            'course_id' => $course->id,
            'duration_minutes' => 60,
            'passing_score' => 70,
            'max_attempts' => 3,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertGreaterThanOrEqual(1, $result->total_exams);
    }

    #[Test]
    public function it_counts_total_exam_attempts()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);

        $examId = DB::table('exams')->insertGetId([
            'name' => 'Exam 1',
            'description' => 'Description',
            'created_by' => $user->id,
            'node_id' => $node->id,
            'course_id' => $course->id,
            'duration_minutes' => 60,
            'passing_score' => 70,
            'max_attempts' => 3,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('exam_attempts')->insert([
            'user_id' => $user->id,
            'exam_id' => $examId,
            'attempt_number' => 1,
            'score' => 80,
            'passed' => 1,
            'answers' => json_encode([]),
            'started_at' => now(),
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertGreaterThanOrEqual(1, $result->total_exam_attempts);
    }

    #[Test]
    public function it_calculates_exam_pass_rate()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);

        $examId = DB::table('exams')->insertGetId([
            'name' => 'Exam 1',
            'description' => 'Description',
            'created_by' => $user->id,
            'node_id' => $node->id,
            'course_id' => $course->id,
            'duration_minutes' => 60,
            'passing_score' => 70,
            'max_attempts' => 3,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('exam_attempts')->insert([
            'user_id' => $user->id,
            'exam_id' => $examId,
            'attempt_number' => 1,
            'score' => 80,
            'passed' => 1,
            'answers' => json_encode([]),
            'started_at' => now(),
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user2 = User::factory()->create();

        DB::table('exam_attempts')->insert([
            'user_id' => $user2->id,
            'exam_id' => $examId,
            'attempt_number' => 1,
            'score' => 40,
            'passed' => 0,
            'answers' => json_encode([]),
            'started_at' => now(),
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(50.0, $result->exam_pass_rate);
    }

    #[Test]
    public function it_returns_zero_exam_pass_rate_when_no_attempts()
    {
        $result = $this->repository->getStats($this->noFilters());

        $this->assertEquals(0, $result->exam_pass_rate);
    }

    #[Test]
    public function it_returns_enrollments_by_month()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $result = $this->repository->getEnrollmentsByRange($this->noFilters());

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertGreaterThanOrEqual(1, $result->count());
        $this->assertInstanceOf(EnrollmentByMonthDTO::class, $result->first());
    }

    #[Test]
    public function it_returns_empty_collection_when_no_enrollments_by_month()
    {
        $result = $this->repository->getEnrollmentsByRange($this->noFilters());

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertEquals(0, $result->count());
    }

    #[Test]
    public function it_groups_enrollments_by_month_correctly()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $course = Course::factory()->create();

        $currentMonth = Carbon::now();

        DB::table('user_has_courses')->insert([
            'user_id' => $user1->id,
            'course_id' => $course->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);

        DB::table('user_has_courses')->insert([
            'user_id' => $user2->id,
            'course_id' => $course->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);

        $result = $this->repository->getEnrollmentsByRange($this->noFilters());

        $this->assertGreaterThanOrEqual(1, $result->count());
        $currentMonthData = $result->first(function ($item) use ($currentMonth) {
            return $item->month === $currentMonth->format('Y-m');
        });
        $this->assertNotNull($currentMonthData);
        $this->assertEquals(2, $currentMonthData->total);
    }

    #[Test]
    public function it_returns_most_completed_courses()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'completed_at' => now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $result = $this->repository->getMostCompletedCourses($this->noFilters());

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertGreaterThanOrEqual(1, $result->count());
        $this->assertInstanceOf(MostCompletedCourseDTO::class, $result->first());
    }

    #[Test]
    public function it_returns_empty_collection_when_no_completed_courses()
    {
        $result = $this->repository->getMostCompletedCourses($this->noFilters());

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertEquals(0, $result->count());
    }

    #[Test]
    public function it_returns_user_activity_by_month()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        DB::table('user_progress')->insert([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $result = $this->repository->getUserActivityByRange($this->noFilters());

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertGreaterThanOrEqual(1, $result->count());
        $this->assertInstanceOf(UserActivityByMonthDTO::class, $result->first());
    }

    #[Test]
    public function it_returns_empty_collection_when_no_user_activity()
    {
        $result = $this->repository->getUserActivityByRange($this->noFilters());

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertEquals(0, $result->count());
    }

    #[Test]
    public function it_counts_active_users_once_per_month_regardless_of_lessons_touched()
    {
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson1 = Lesson::factory()->create(['node_id' => $node->id]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node->id]);

        $currentMonth = Carbon::now();

        // Same user touching two different lessons this month should count once.
        DB::table('user_progress')->insert([
            'user_id' => $user1->id,
            'lesson_id' => $lesson1->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);
        DB::table('user_progress')->insert([
            'user_id' => $user1->id,
            'lesson_id' => $lesson2->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);
        DB::table('user_progress')->insert([
            'user_id' => $user2->id,
            'lesson_id' => $lesson1->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);

        $result = $this->repository->getUserActivityByRange($this->noFilters());

        $currentMonthData = $result->first(function ($item) use ($currentMonth) {
            return $item->month === $currentMonth->format('Y-m');
        });
        $this->assertNotNull($currentMonthData);
        $this->assertEquals(2, $currentMonthData->active_users);
    }

    // ---- Director scope: tenant_id ---------------------------------------

    #[Test]
    public function it_scopes_total_students_by_tenant_id()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'api']);

        $student1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $student1->roles()->attach($studentRole);
        $student2 = User::factory()->create(['tenant_id' => $tenant2->id]);
        $student2->roles()->attach($studentRole);

        $dto = DashboardRepositoryDTO::fromArray(['tenant_id' => $tenant1->id]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_students);
    }

    #[Test]
    public function it_scopes_total_courses_by_tenant_id_via_instructor()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $instructor1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $instructor2 = User::factory()->create(['tenant_id' => $tenant2->id]);

        Course::factory()->create(['instructor_id' => $instructor1->id]);
        Course::factory()->create(['instructor_id' => $instructor2->id]);

        $dto = DashboardRepositoryDTO::fromArray(['tenant_id' => $tenant1->id]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_courses);
    }

    #[Test]
    public function it_counts_exactly_one_tenant_when_scoped_to_a_single_tenant_id()
    {
        Tenant::factory()->count(3)->create();
        $scopedTenant = Tenant::factory()->create();

        $dto = DashboardRepositoryDTO::fromArray(['tenant_id' => $scopedTenant->id]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_tenants);
    }

    #[Test]
    public function it_counts_tenants_matching_an_array_of_tenant_ids()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        Tenant::factory()->create();

        $dto = DashboardRepositoryDTO::fromArray(['tenant_id' => [$tenant1->id, $tenant2->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(2, $result->total_tenants);
    }

    // ---- Manager scope: customer_id ---------------------------------------

    #[Test]
    public function it_scopes_total_students_by_customer_id()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'api']);

        $student1 = User::factory()->create(['customer_id' => $customer1->id]);
        $student1->roles()->attach($studentRole);
        $student2 = User::factory()->create(['customer_id' => $customer2->id]);
        $student2->roles()->attach($studentRole);

        $dto = DashboardRepositoryDTO::fromArray(['customer_id' => $customer1->id]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_students);
    }

    #[Test]
    public function it_counts_exactly_one_tenant_when_scoped_to_a_single_customer_id()
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);
        User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id]);

        $dto = DashboardRepositoryDTO::fromArray(['customer_id' => $customer->id]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_tenants);
    }

    // ---- Trainer scope: course_id -----------------------------------------

    #[Test]
    public function it_scopes_total_courses_by_course_id_directly()
    {
        $ownCourse = Course::factory()->create();
        Course::factory()->count(2)->create();

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_courses);
    }

    #[Test]
    public function it_scopes_total_nodes_by_course_id()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        Node::factory()->count(2)->create(['course_id' => $ownCourse->id]);
        Node::factory()->count(3)->create(['course_id' => $otherCourse->id]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(2, $result->total_nodes);
    }

    #[Test]
    public function it_scopes_total_lessons_by_course_id()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $ownNode = Node::factory()->create(['course_id' => $ownCourse->id]);
        $otherNode = Node::factory()->create(['course_id' => $otherCourse->id]);
        Lesson::factory()->count(2)->create(['node_id' => $ownNode->id]);
        Lesson::factory()->count(4)->create(['node_id' => $otherNode->id]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(2, $result->total_lessons);
    }

    #[Test]
    public function it_scopes_total_students_by_course_id_via_enrollment()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'api']);

        $enrolledStudent = User::factory()->create();
        $enrolledStudent->roles()->attach($studentRole);
        DB::table('user_has_courses')->insert([
            'user_id' => $enrolledStudent->id,
            'course_id' => $ownCourse->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherStudent = User::factory()->create();
        $otherStudent->roles()->attach($studentRole);
        DB::table('user_has_courses')->insert([
            'user_id' => $otherStudent->id,
            'course_id' => $otherCourse->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_students);
    }

    #[Test]
    public function it_scopes_total_enrollments_by_course_id()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user1->id,
            'course_id' => $ownCourse->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('user_has_courses')->insert([
            'user_id' => $user2->id,
            'course_id' => $otherCourse->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_enrollments);
    }

    #[Test]
    public function it_scopes_total_exams_by_course_id_via_instructor_of_the_exam_creator()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();

        // Exam created by the instructor of $ownCourse counts.
        DB::table('exams')->insert([
            'name' => 'Owned exam',
            'description' => 'Description',
            'created_by' => $ownCourse->instructor_id,
            'node_id' => null,
            'course_id' => null,
            'duration_minutes' => 60,
            'passing_score' => 70,
            'max_attempts' => 3,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Exam created by an unrelated instructor does not count.
        DB::table('exams')->insert([
            'name' => 'Other exam',
            'description' => 'Description',
            'created_by' => $otherCourse->instructor_id,
            'node_id' => null,
            'course_id' => null,
            'duration_minutes' => 60,
            'passing_score' => 70,
            'max_attempts' => 3,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_exams);
    }

    #[Test]
    public function it_scopes_total_exam_attempts_by_course_id_via_enrolled_user()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();

        $enrolledUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $enrolledUser->id,
            'course_id' => $ownCourse->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $otherUser->id,
            'course_id' => $otherCourse->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $examId = DB::table('exams')->insertGetId([
            'name' => 'Exam 1',
            'description' => 'Description',
            'created_by' => $enrolledUser->id,
            'node_id' => null,
            'course_id' => null,
            'duration_minutes' => 60,
            'passing_score' => 70,
            'max_attempts' => 3,
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('exam_attempts')->insert([
            'user_id' => $enrolledUser->id,
            'exam_id' => $examId,
            'attempt_number' => 1,
            'score' => 80,
            'passed' => 1,
            'answers' => json_encode([]),
            'started_at' => now(),
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('exam_attempts')->insert([
            'user_id' => $otherUser->id,
            'exam_id' => $examId,
            'attempt_number' => 1,
            'score' => 40,
            'passed' => 0,
            'answers' => json_encode([]),
            'started_at' => now(),
            'completed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_exam_attempts);
    }

    #[Test]
    public function it_scopes_most_completed_courses_by_course_id()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user1->id,
            'course_id' => $ownCourse->id,
            'completed_at' => now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('user_has_courses')->insert([
            'user_id' => $user2->id,
            'course_id' => $otherCourse->id,
            'completed_at' => now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getMostCompletedCourses($dto);

        $this->assertCount(1, $result);
        $this->assertEquals($ownCourse->id, $result->first()->id);
    }

    #[Test]
    public function it_scopes_user_activity_by_month_by_course_id_via_enrollment()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $ownCourse->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $enrolledUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $enrolledUser->id,
            'course_id' => $ownCourse->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $otherUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $otherUser->id,
            'course_id' => $otherCourse->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $currentMonth = Carbon::now();

        DB::table('user_progress')->insert([
            'user_id' => $enrolledUser->id,
            'lesson_id' => $lesson->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);
        DB::table('user_progress')->insert([
            'user_id' => $otherUser->id,
            'lesson_id' => $lesson->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [$ownCourse->id]]);
        $result = $this->repository->getUserActivityByRange($dto);

        $currentMonthData = $result->first(function ($item) use ($currentMonth) {
            return $item->month === $currentMonth->format('Y-m');
        });
        $this->assertNotNull($currentMonthData);
        $this->assertEquals(1, $currentMonthData->active_users);
    }

    #[Test]
    public function it_scopes_user_activity_by_month_by_tenant_id()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $user1 = User::factory()->create(['tenant_id' => $tenant1->id]);
        $user2 = User::factory()->create(['tenant_id' => $tenant2->id]);

        $currentMonth = Carbon::now();

        DB::table('user_progress')->insert([
            'user_id' => $user1->id,
            'lesson_id' => $lesson->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);
        DB::table('user_progress')->insert([
            'user_id' => $user2->id,
            'lesson_id' => $lesson->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['tenant_id' => $tenant1->id]);
        $result = $this->repository->getUserActivityByRange($dto);

        $currentMonthData = $result->first(function ($item) use ($currentMonth) {
            return $item->month === $currentMonth->format('Y-m');
        });
        $this->assertNotNull($currentMonthData);
        $this->assertEquals(1, $currentMonthData->active_users);
    }

    #[Test]
    public function it_returns_zero_stats_when_course_id_is_the_no_match_sentinel()
    {
        // Simula um Trainer sem curso próprio: DashboardRequest::prepareForValidation
        // cai para course_id = [0] nesse caso, exatamente para não deixar o when()
        // do Repository ignorar o filtro (quando o array é [], when([]) é falsy e o
        // filtro não é aplicado, devolvendo estatísticas globais em vez de vazias).
        Course::factory()->count(3)->create();

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => [0]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(0, $result->total_courses);
    }

    #[Test]
    public function it_returns_global_stats_when_course_id_is_an_empty_array()
    {
        // Contraprova do teste acima: confirma que quando o filtro chega vazio (o bug
        // original), o Repository ignora o filtro e conta os cursos de todo mundo.
        Course::factory()->count(3)->create();

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => []]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(3, $result->total_courses);
    }

    // ---- Filter shape coverage: an id can be a scalar OR an array of ids ---
    // (Admin/Developer can combine multiple tenants/customers/courses; Trainer's
    // course_id always comes in as an array, so the scalar branch is otherwise
    // never exercised for course_id.)

    #[Test]
    public function it_scopes_stats_by_customer_id_as_an_array()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        $studentRole = Role::firstOrCreate(['name' => 'Student', 'guard_name' => 'api']);

        $student1 = User::factory()->create(['customer_id' => $customer1->id]);
        $student1->roles()->attach($studentRole);
        $student2 = User::factory()->create(['customer_id' => $customer2->id]);
        $student2->roles()->attach($studentRole);
        $outsider = User::factory()->create();
        $outsider->roles()->attach($studentRole);

        $dto = DashboardRepositoryDTO::fromArray(['customer_id' => [$customer1->id, $customer2->id]]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(2, $result->total_students);
    }

    #[Test]
    public function it_scopes_stats_by_course_id_as_a_scalar()
    {
        $course = Course::factory()->create();
        Course::factory()->create();

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => $course->id]);
        $result = $this->repository->getStats($dto);

        $this->assertEquals(1, $result->total_courses);
    }

    #[Test]
    public function it_evaluates_enrollments_by_month_with_array_filters()
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create();
        $course = Course::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id]);

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dto = DashboardRepositoryDTO::fromArray([
            'tenant_id' => [$tenant->id],
            'customer_id' => [$customer->id],
            'course_id' => [$course->id],
        ]);
        $result = $this->repository->getEnrollmentsByRange($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertGreaterThanOrEqual(1, $result->count());
    }

    #[Test]
    public function it_evaluates_enrollments_by_month_with_scalar_filters()
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create();
        $course = Course::factory()->create();
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id]);

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dto = DashboardRepositoryDTO::fromArray([
            'tenant_id' => $tenant->id,
            'customer_id' => $customer->id,
            'course_id' => $course->id,
        ]);
        $result = $this->repository->getEnrollmentsByRange($dto);

        $this->assertInstanceOf(Collection::class, $result);
        $this->assertGreaterThanOrEqual(1, $result->count());
    }

    #[Test]
    public function it_scopes_most_completed_courses_by_tenant_id_and_customer_id_in_both_shapes()
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create();
        $ownCourse = Course::factory()->create();
        $user1 = User::factory()->create(['tenant_id' => $tenant->id]);
        $user2 = User::factory()->create(['customer_id' => $customer->id]);

        DB::table('user_has_courses')->insert([
            'user_id' => $user1->id,
            'course_id' => $ownCourse->id,
            'completed_at' => now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // tenant_id escalar + customer_id array
        $dto = DashboardRepositoryDTO::fromArray([
            'tenant_id' => $tenant->id,
            'customer_id' => [$customer->id],
        ]);
        $result = $this->repository->getMostCompletedCourses($dto);
        $this->assertInstanceOf(Collection::class, $result);

        // tenant_id array + customer_id escalar
        $dto2 = DashboardRepositoryDTO::fromArray([
            'tenant_id' => [$tenant->id],
            'customer_id' => $customer->id,
        ]);
        $result2 = $this->repository->getMostCompletedCourses($dto2);
        $this->assertInstanceOf(Collection::class, $result2);
    }

    #[Test]
    public function it_scopes_most_completed_courses_by_course_id_as_a_scalar()
    {
        $ownCourse = Course::factory()->create();
        $otherCourse = Course::factory()->create();
        $user1 = User::factory()->create();
        $user2 = User::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user1->id,
            'course_id' => $ownCourse->id,
            'completed_at' => now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('user_has_courses')->insert([
            'user_id' => $user2->id,
            'course_id' => $otherCourse->id,
            'completed_at' => now()->toDateTimeString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['course_id' => $ownCourse->id]);
        $result = $this->repository->getMostCompletedCourses($dto);

        $this->assertCount(1, $result);
        $this->assertEquals($ownCourse->id, $result->first()->id);
    }

    #[Test]
    public function it_evaluates_user_activity_by_month_with_array_tenant_and_customer_filters()
    {
        $tenant = Tenant::factory()->create();
        $customer = Customer::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'customer_id' => $customer->id]);

        $currentMonth = Carbon::now();
        DB::table('user_progress')->insert([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);

        $dto = DashboardRepositoryDTO::fromArray([
            'tenant_id' => [$tenant->id],
            'customer_id' => [$customer->id],
            'course_id' => $course->id,
        ]);
        $result = $this->repository->getUserActivityByRange($dto);

        $this->assertInstanceOf(Collection::class, $result);
    }

    #[Test]
    public function it_scopes_user_activity_by_month_by_customer_id_as_a_scalar()
    {
        $customer = Customer::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        $enrolledUser = User::factory()->create(['customer_id' => $customer->id]);
        $otherUser = User::factory()->create();

        $currentMonth = Carbon::now();
        DB::table('user_progress')->insert([
            'user_id' => $enrolledUser->id,
            'lesson_id' => $lesson->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);
        DB::table('user_progress')->insert([
            'user_id' => $otherUser->id,
            'lesson_id' => $lesson->id,
            'created_at' => $currentMonth,
            'updated_at' => $currentMonth,
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['customer_id' => $customer->id]);
        $result = $this->repository->getUserActivityByRange($dto);

        $currentMonthData = $result->first(function ($item) use ($currentMonth) {
            return $item->month === $currentMonth->format('Y-m');
        });
        $this->assertNotNull($currentMonthData);
        $this->assertEquals(1, $currentMonthData->active_users);
    }

    // ---- time_range filtering --------------------------------------------

    #[Test]
    public function it_scopes_enrollments_by_range_to_today_when_time_range_is_day()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $outsideUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $outsideUser->id,
            'course_id' => $course->id,
            'created_at' => Carbon::now()->subDays(3),
            'updated_at' => Carbon::now()->subDays(3),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'day']);
        $result = $this->repository->getEnrollmentsByRange($dto);

        $total = $result->sum('total');
        $this->assertEquals(1, $total);
    }

    #[Test]
    public function it_scopes_enrollments_by_range_to_this_week_when_time_range_is_week()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $outsideUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $outsideUser->id,
            'course_id' => $course->id,
            'created_at' => Carbon::now()->subWeeks(2),
            'updated_at' => Carbon::now()->subWeeks(2),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'week']);
        $result = $this->repository->getEnrollmentsByRange($dto);

        $total = $result->sum('total');
        $this->assertEquals(1, $total);
    }

    #[Test]
    public function it_scopes_enrollments_by_range_to_this_month_when_time_range_is_month()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $outsideUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $outsideUser->id,
            'course_id' => $course->id,
            'created_at' => Carbon::now()->subMonths(3),
            'updated_at' => Carbon::now()->subMonths(3),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'month']);
        $result = $this->repository->getEnrollmentsByRange($dto);

        $total = $result->sum('total');
        $this->assertEquals(1, $total);
    }

    #[Test]
    public function it_scopes_most_completed_courses_to_today_when_time_range_is_day()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'completed_at' => Carbon::now(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $oldUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $oldUser->id,
            'course_id' => $course->id,
            'completed_at' => Carbon::now()->subDays(3),
            'created_at' => Carbon::now()->subDays(3),
            'updated_at' => Carbon::now()->subDays(3),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'day']);
        $result = $this->repository->getMostCompletedCourses($dto);

        $this->assertEquals(1, $result->first()->completions);
    }

    #[Test]
    public function it_scopes_most_completed_courses_to_this_week_when_time_range_is_week()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'completed_at' => Carbon::now(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $oldUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $oldUser->id,
            'course_id' => $course->id,
            'completed_at' => Carbon::now()->subWeeks(2),
            'created_at' => Carbon::now()->subWeeks(2),
            'updated_at' => Carbon::now()->subWeeks(2),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'week']);
        $result = $this->repository->getMostCompletedCourses($dto);

        $this->assertEquals(1, $result->first()->completions);
    }

    #[Test]
    public function it_scopes_most_completed_courses_to_this_month_when_time_range_is_month()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();

        DB::table('user_has_courses')->insert([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'completed_at' => Carbon::now(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $oldUser = User::factory()->create();
        DB::table('user_has_courses')->insert([
            'user_id' => $oldUser->id,
            'course_id' => $course->id,
            'completed_at' => Carbon::now()->subMonths(3),
            'created_at' => Carbon::now()->subMonths(3),
            'updated_at' => Carbon::now()->subMonths(3),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'month']);
        $result = $this->repository->getMostCompletedCourses($dto);

        $this->assertEquals(1, $result->first()->completions);
    }

    #[Test]
    public function it_scopes_user_activity_by_range_to_today_when_time_range_is_day()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        DB::table('user_progress')->insert([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $oldUser = User::factory()->create();
        DB::table('user_progress')->insert([
            'user_id' => $oldUser->id,
            'lesson_id' => $lesson->id,
            'created_at' => Carbon::now()->subDays(3),
            'updated_at' => Carbon::now()->subDays(3),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'day']);
        $result = $this->repository->getUserActivityByRange($dto);

        $total = $result->sum('active_users');
        $this->assertEquals(1, $total);
    }

    #[Test]
    public function it_scopes_user_activity_by_range_to_this_week_when_time_range_is_week()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        DB::table('user_progress')->insert([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $oldUser = User::factory()->create();
        DB::table('user_progress')->insert([
            'user_id' => $oldUser->id,
            'lesson_id' => $lesson->id,
            'created_at' => Carbon::now()->subWeeks(2),
            'updated_at' => Carbon::now()->subWeeks(2),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'week']);
        $result = $this->repository->getUserActivityByRange($dto);

        $total = $result->sum('active_users');
        $this->assertEquals(1, $total);
    }

    #[Test]
    public function it_scopes_user_activity_by_range_to_this_month_when_time_range_is_month()
    {
        $user = User::factory()->create();
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);

        DB::table('user_progress')->insert([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $oldUser = User::factory()->create();
        DB::table('user_progress')->insert([
            'user_id' => $oldUser->id,
            'lesson_id' => $lesson->id,
            'created_at' => Carbon::now()->subMonths(3),
            'updated_at' => Carbon::now()->subMonths(3),
        ]);

        $dto = DashboardRepositoryDTO::fromArray(['time_range' => 'month']);
        $result = $this->repository->getUserActivityByRange($dto);

        $total = $result->sum('active_users');
        $this->assertEquals(1, $total);
    }

    // ---- total_users scope ------------------------------------------------

    #[Test]
    public function it_scopes_total_users_by_tenant_id()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        User::factory()->count(2)->create(['tenant_id' => $tenant1->id]);
        User::factory()->count(3)->create(['tenant_id' => $tenant2->id]);

        $result = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['tenant_id' => $tenant1->id]));

        $this->assertEquals(2, $result->total_users);
    }

    #[Test]
    public function it_scopes_total_users_by_array_of_tenant_ids()
    {
        $tenant1 = Tenant::factory()->create();
        $tenant2 = Tenant::factory()->create();
        $tenant3 = Tenant::factory()->create();
        User::factory()->count(2)->create(['tenant_id' => $tenant1->id]);
        User::factory()->count(3)->create(['tenant_id' => $tenant2->id]);
        User::factory()->count(4)->create(['tenant_id' => $tenant3->id]);

        $result = $this->repository->getStats(DashboardRepositoryDTO::fromArray([
            'tenant_id' => [$tenant1->id, $tenant2->id],
        ]));

        $this->assertEquals(5, $result->total_users);
    }

    #[Test]
    public function it_scopes_total_users_by_customer_id()
    {
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();
        User::factory()->count(2)->create(['customer_id' => $customer1->id]);
        User::factory()->count(3)->create(['customer_id' => $customer2->id]);

        $result = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['customer_id' => $customer1->id]));

        $this->assertEquals(2, $result->total_users);
    }

    #[Test]
    public function it_scopes_total_users_by_course_id_as_integer_and_array()
    {
        $courseA = Course::factory()->create();
        $courseB = Course::factory()->create();
        $userA = User::factory()->create();
        $userB = User::factory()->create();
        $userA->courses()->attach($courseA->id);
        $userB->courses()->attach($courseB->id);
        User::factory()->create();

        $single = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['course_id' => $courseA->id]));
        $many = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['course_id' => [$courseA->id, $courseB->id]]));

        $this->assertEquals(1, $single->total_users);
        $this->assertEquals(2, $many->total_users);
    }

    #[Test]
    public function it_does_not_double_count_total_users_enrolled_in_several_scoped_courses()
    {
        $courseA = Course::factory()->create();
        $courseB = Course::factory()->create();
        $user = User::factory()->create();
        $user->courses()->attach([$courseA->id, $courseB->id]);

        $result = $this->repository->getStats(DashboardRepositoryDTO::fromArray([
            'course_id' => [$courseA->id, $courseB->id],
        ]));

        $this->assertEquals(1, $result->total_users);
    }

    #[Test]
    public function it_combines_tenant_and_course_filters_on_total_users_with_and()
    {
        $tenant = Tenant::factory()->create();
        $course = Course::factory()->create();
        $inside = User::factory()->create(['tenant_id' => $tenant->id]);
        $outside = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);
        $inside->courses()->attach($course->id);
        $outside->courses()->attach($course->id);
        User::factory()->create(['tenant_id' => $tenant->id]); // do tenant, mas sem o curso

        $result = $this->repository->getStats(DashboardRepositoryDTO::fromArray([
            'tenant_id' => $tenant->id,
            'course_id' => $course->id,
        ]));

        $this->assertEquals(1, $result->total_users);
    }

    // ---- exam_pass_rate scope ---------------------------------------------

    #[Test]
    public function it_scopes_exam_pass_rate_by_array_of_tenant_ids()
    {
        $t1 = Tenant::factory()->create();
        $t2 = Tenant::factory()->create();
        $u1 = User::factory()->create(['tenant_id' => $t1->id]);
        $u2 = User::factory()->create(['tenant_id' => $t2->id]);
        $outside = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        ExamAttempt::factory()->create(['user_id' => $u1->id, 'passed' => 1]);
        ExamAttempt::factory()->create(['user_id' => $u2->id, 'passed' => 0]);
        ExamAttempt::factory()->count(5)->create(['user_id' => $outside->id, 'passed' => 1]);

        $result = $this->repository->getStats(DashboardRepositoryDTO::fromArray([
            'tenant_id' => [$t1->id, $t2->id],
        ]));

        $this->assertEquals(2, $result->total_exam_attempts);
        $this->assertEquals(50, $result->exam_pass_rate);
    }

    #[Test]
    public function it_scopes_exam_pass_rate_by_customer_id_as_scalar_and_array()
    {
        $c1 = Customer::factory()->create();
        $c2 = Customer::factory()->create();
        $u1 = User::factory()->create(['customer_id' => $c1->id]);
        $u2 = User::factory()->create(['customer_id' => $c2->id]);
        $outside = User::factory()->create(['customer_id' => Customer::factory()->create()->id]);

        ExamAttempt::factory()->create(['user_id' => $u1->id, 'passed' => 1]);
        ExamAttempt::factory()->create(['user_id' => $u2->id, 'passed' => 0]);
        ExamAttempt::factory()->count(4)->create(['user_id' => $outside->id, 'passed' => 1]);

        $scalar = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['customer_id' => $c1->id]));
        $array = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['customer_id' => [$c1->id, $c2->id]]));

        $this->assertEquals(100, $scalar->exam_pass_rate);
        $this->assertEquals(50, $array->exam_pass_rate);
    }

    #[Test]
    public function it_scopes_exam_pass_rate_by_course_id_as_scalar_and_array()
    {
        $courseA = Course::factory()->create();
        $courseB = Course::factory()->create();
        $a = User::factory()->create();
        $b = User::factory()->create();
        $outside = User::factory()->create();
        $a->courses()->attach($courseA->id);
        $b->courses()->attach($courseB->id);

        ExamAttempt::factory()->create(['user_id' => $a->id, 'passed' => 1]);
        ExamAttempt::factory()->create(['user_id' => $b->id, 'passed' => 0]);
        ExamAttempt::factory()->count(4)->create(['user_id' => $outside->id, 'passed' => 1]);

        $scalar = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['course_id' => $courseA->id]));
        $array = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['course_id' => [$courseA->id, $courseB->id]]));

        $this->assertEquals(100, $scalar->exam_pass_rate);
        $this->assertEquals(50, $array->exam_pass_rate);
    }

    #[Test]
    public function it_scopes_exam_pass_rate_numerator_by_tenant_id()
    {
        $tenant = Tenant::factory()->create();
        $inside = User::factory()->create(['tenant_id' => $tenant->id]);
        $outside = User::factory()->create(['tenant_id' => Tenant::factory()->create()->id]);

        // dentro do tenant: 1 aprovada de 2 -> 50%
        ExamAttempt::factory()->create(['user_id' => $inside->id, 'passed' => 1]);
        ExamAttempt::factory()->create(['user_id' => $inside->id, 'passed' => 0]);
        // fora do tenant: aprovadas nao podem entrar no numerador
        ExamAttempt::factory()->count(5)->create(['user_id' => $outside->id, 'passed' => 1]);

        $result = $this->repository->getStats(DashboardRepositoryDTO::fromArray(['tenant_id' => $tenant->id]));

        $this->assertEquals(2, $result->total_exam_attempts);
        $this->assertEquals(50, $result->exam_pass_rate);
    }

    // ---- granularity (one point per day / week / month) -------------------

    private function enrollOn(Carbon $date, ?User $user = null, ?Course $course = null): void
    {
        DB::table('user_has_courses')->insert([
            'user_id' => ($user ?? User::factory()->create())->id,
            'course_id' => ($course ?? Course::factory()->create())->id,
            'created_at' => $date,
            'updated_at' => $date,
        ]);
    }

    #[Test]
    public function it_returns_one_enrollment_point_per_day_for_the_last_30_days_filling_empty_days_with_zero()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-29 12:00:00'));
        $this->enrollOn(Carbon::now());
        $this->enrollOn(Carbon::now());
        $this->enrollOn(Carbon::now()->subDays(2));
        $this->enrollOn(Carbon::now()->subDays(40));

        $result = $this->repository->getEnrollmentsByRange(DashboardRepositoryDTO::fromArray(['granularity' => 'day']));

        $this->assertCount(30, $result);
        $this->assertContainsOnlyInstancesOf(EnrollmentByMonthDTO::class, $result);
        $this->assertSame('2026-09-30', $result->first()->month);
        $this->assertSame('2026-10-29', $result->last()->month);
        $byDay = $result->pluck('total', 'month');
        $this->assertSame(2, $byDay['2026-10-29']);
        $this->assertSame(1, $byDay['2026-10-27']);
        $this->assertSame(0, $byDay['2026-10-28']);
        $this->assertSame(3, $result->sum('total'));
        Carbon::setTestNow();
    }

    #[Test]
    public function it_returns_one_enrollment_point_per_week_labelled_by_its_monday()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-29 12:00:00')); // Thursday; its week starts on 2026-10-26
        $this->enrollOn(Carbon::parse('2026-10-28 09:00:00'));
        $this->enrollOn(Carbon::parse('2026-10-26 00:30:00'));
        $this->enrollOn(Carbon::parse('2026-10-18 23:00:00')); // Sunday of the previous week (Monday 2026-10-12)
        $this->enrollOn(Carbon::parse('2026-01-05 10:00:00')); // outside the 12-week window

        $result = $this->repository->getEnrollmentsByRange(DashboardRepositoryDTO::fromArray(['granularity' => 'week']));

        $this->assertCount(12, $result);
        $this->assertSame('2026-08-10', $result->first()->month);
        $this->assertSame('2026-10-26', $result->last()->month);
        $byWeek = $result->pluck('total', 'month');
        $this->assertSame(2, $byWeek['2026-10-26']);
        $this->assertSame(1, $byWeek['2026-10-12']);
        $this->assertSame(0, $byWeek['2026-10-19']);
        Carbon::setTestNow();
    }

    #[Test]
    public function it_returns_the_last_six_months_with_zeros_when_granularity_is_month()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-29 12:00:00'));
        $this->enrollOn(Carbon::parse('2026-10-02 10:00:00'));
        $this->enrollOn(Carbon::parse('2026-07-15 10:00:00'));
        $this->enrollOn(Carbon::parse('2026-03-15 10:00:00')); // outside the 6-month window

        $result = $this->repository->getEnrollmentsByRange(DashboardRepositoryDTO::fromArray(['granularity' => 'month']));

        $this->assertSame(['2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10'], $result->pluck('month')->all());
        $this->assertSame([0, 0, 1, 0, 0, 1], $result->pluck('total')->all());
        Carbon::setTestNow();
    }

    #[Test]
    public function granularity_ignores_the_time_range_window_for_enrollments()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-29 12:00:00'));
        $this->enrollOn(Carbon::parse('2026-10-20 10:00:00'));

        $result = $this->repository->getEnrollmentsByRange(
            DashboardRepositoryDTO::fromArray(['granularity' => 'day', 'time_range' => 'day'])
        );

        $this->assertCount(30, $result);
        $this->assertSame(1, $result->sum('total'));
        Carbon::setTestNow();
    }

    #[Test]
    public function granularity_keeps_the_tenant_scope_for_enrollments()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-29 12:00:00'));
        $tenant = Tenant::factory()->create();
        $other = Tenant::factory()->create();
        $this->enrollOn(Carbon::now(), User::factory()->create(['tenant_id' => $tenant->id]));
        $this->enrollOn(Carbon::now(), User::factory()->create(['tenant_id' => $other->id]));

        $result = $this->repository->getEnrollmentsByRange(
            DashboardRepositoryDTO::fromArray(['granularity' => 'day', 'tenant_id' => $tenant->id])
        );

        $this->assertSame(1, $result->sum('total'));
        Carbon::setTestNow();
    }

    #[Test]
    public function it_counts_distinct_active_users_per_day_and_fills_empty_days_with_zero()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-29 12:00:00'));
        $lesson = Lesson::factory()->create();
        $users = User::factory()->count(2)->create();
        foreach ([$users[0], $users[0], $users[1]] as $i => $user) {
            DB::table('user_progress')->insert([
                'user_id' => $user->id,
                'lesson_id' => Lesson::factory()->create()->id,
                'created_at' => Carbon::now(),
                'updated_at' => Carbon::now(),
            ]);
        }
        DB::table('user_progress')->insert([
            'user_id' => $users[0]->id,
            'lesson_id' => $lesson->id,
            'created_at' => Carbon::now()->subDays(40),
            'updated_at' => Carbon::now()->subDays(40),
        ]);

        $result = $this->repository->getUserActivityByRange(DashboardRepositoryDTO::fromArray(['granularity' => 'day']));

        $this->assertCount(30, $result);
        $this->assertContainsOnlyInstancesOf(UserActivityByMonthDTO::class, $result);
        $byDay = $result->pluck('active_users', 'month');
        $this->assertSame(2, $byDay['2026-10-29']);
        $this->assertSame(0, $byDay['2026-10-28']);
        Carbon::setTestNow();
    }

    #[Test]
    public function it_returns_weekly_and_monthly_active_users_buckets()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-29 12:00:00'));
        $user = User::factory()->create();
        DB::table('user_progress')->insert([
            'user_id' => $user->id,
            'lesson_id' => Lesson::factory()->create()->id,
            'created_at' => Carbon::parse('2026-10-27 10:00:00'),
            'updated_at' => Carbon::parse('2026-10-27 10:00:00'),
        ]);

        $weekly = $this->repository->getUserActivityByRange(DashboardRepositoryDTO::fromArray(['granularity' => 'week']));
        $monthly = $this->repository->getUserActivityByRange(DashboardRepositoryDTO::fromArray(['granularity' => 'month']));

        $this->assertCount(12, $weekly);
        $this->assertSame(1, $weekly->pluck('active_users', 'month')['2026-10-26']);
        $this->assertSame(['2026-05', '2026-06', '2026-07', '2026-08', '2026-09', '2026-10'], $monthly->pluck('month')->all());
        $this->assertSame(1, $monthly->last()->active_users);
        Carbon::setTestNow();
    }

    #[Test]
    public function without_granularity_enrollments_keep_grouping_by_month_without_zero_fill()
    {
        Carbon::setTestNow(Carbon::parse('2026-10-29 12:00:00'));
        $this->enrollOn(Carbon::parse('2026-10-02 10:00:00'));

        $result = $this->repository->getEnrollmentsByRange($this->noFilters());

        $this->assertSame(['2026-10'], $result->pluck('month')->all());
        Carbon::setTestNow();
    }
}
