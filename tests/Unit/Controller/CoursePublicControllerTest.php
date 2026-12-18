<?php

namespace Controller;

use App\Models\Exam;
use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Support\MakesGlobalUsers;
use Tests\TestCase;

class CoursePublicControllerTest extends TestCase
{
    use MakesGlobalUsers;

    private const LIST_URL = '/api/public/courses/list';
    private const SHOW_URL = '/api/public/courses/';
    private const MOST_ACQUIRED_URL = '/api/public/courses/most-acquired-courses';
    private const GUEST_HEADERS = ['Accept' => 'application/json'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeUsersGlobalByDefault();
    }

    private function acquire(User $buyer, Course $course): void
    {
        $buyer->courses()->attach($course->id, ['created_at' => now()->startOfMonth()]);
    }

    #[Test]
    public function a_guest_without_token_receives_only_active_courses()
    {
        $active = Course::factory()->create(['is_active' => true]);
        Course::factory()->create(['is_active' => false]);

        $response = $this->getJson(self::LIST_URL, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['*' => ['id', 'name', 'price', 'training']], 'links', 'meta']);
        $this->assertSame([$active->id], array_column($response->json('data'), 'id'));
    }

    #[Test]
    public function list_ignores_is_active_sent_by_the_client()
    {
        Course::factory()->create(['is_active' => true]);
        Course::factory()->create(['is_active' => false]);

        $response = $this->getJson(self::LIST_URL . '?is_active=0', self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
    }

    #[Test]
    public function list_exposes_only_the_names_of_the_related_users()
    {
        $course = Course::factory()->create();

        $item = $this->getJson(self::LIST_URL, self::GUEST_HEADERS)->json('data.0');

        $this->assertSame($course->instructor->name, $item['instructor_name']);
        $this->assertSame($course->supervisor->name, $item['supervisor_name']);
        $this->assertSame($course->created_by_user->name, $item['created_by_name']);
        foreach (['instructor', 'supervisor', 'created_by'] as $hiddenKey) {
            $this->assertArrayNotHasKey($hiddenKey, $item);
        }
        $this->assertNull($item['exam']);
    }

    #[Test]
    public function list_counts_the_lessons_of_the_course()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        Lesson::factory()->count(2)->create(['node_id' => $node->id]);

        $item = $this->getJson(self::LIST_URL, self::GUEST_HEADERS)->json('data.0');

        $this->assertSame(2, $item['lessons_count']);
    }

    #[Test]
    public function list_filters_by_name()
    {
        Course::factory()->create(['name' => 'Laravel Basics']);
        Course::factory()->create(['name' => 'Cooking 101']);

        $response = $this->getJson(self::LIST_URL . '?name=Laravel', self::GUEST_HEADERS);

        $this->assertSame(['Laravel Basics'], array_column($response->json('data'), 'name'));
    }

    #[Test]
    public function list_paginates_with_per_page()
    {
        Course::factory()->count(5)->create();

        $response = $this->getJson(self::LIST_URL . '?perPage=2', self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
        $this->assertSame(5, $response->json('meta.total'));
    }

    #[Test]
    public function list_rejects_per_page_above_the_limit_or_all()
    {
        $this->getJson(self::LIST_URL . '?perPage=51', self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson(self::LIST_URL . '?perPage=all', self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson(self::LIST_URL . '?perPage=0', self::GUEST_HEADERS)->assertStatus(422);
    }

    #[Test]
    public function list_rejects_certificate_validity_months_and_private_order_columns()
    {
        $this->getJson(self::LIST_URL . '?certificate_validity_months=12', self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson(self::LIST_URL . '?orderColumn=instructor_id', self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson(self::LIST_URL . '?orderColumn=created_by', self::GUEST_HEADERS)->assertStatus(422);
    }

    public static function listIntegerOrArrayFields(): array
    {
        return [
            'training_id' => ['training_id'],
            'course_dependency_id' => ['course_dependency_id'],
            'entity_id' => ['entity_id'],
        ];
    }

    #[Test]
    #[DataProvider('listIntegerOrArrayFields')]
    public function list_accepts_an_integer_or_an_array_of_integers(string $field)
    {
        $this->getJson(self::LIST_URL . "?$field=1", self::GUEST_HEADERS)->assertStatus(200);
        $this->getJson(self::LIST_URL . "?{$field}[]=1&{$field}[]=2", self::GUEST_HEADERS)->assertStatus(200);
    }

    #[Test]
    #[DataProvider('listIntegerOrArrayFields')]
    public function list_rejects_a_non_integer_or_an_array_with_a_non_integer(string $field)
    {
        $this->getJson(self::LIST_URL . "?$field=abc", self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson(self::LIST_URL . "?{$field}[]=1&{$field}[]=abc", self::GUEST_HEADERS)->assertStatus(422);
    }

    #[Test]
    public function list_filters_by_an_array_of_training_ids()
    {
        $first = Course::factory()->create();
        $second = Course::factory()->create();
        Course::factory()->create();

        $response = $this->getJson(
            self::LIST_URL . "?training_id[]={$first->training_id}&training_id[]={$second->training_id}",
            self::GUEST_HEADERS
        );

        $this->assertEqualsCanonicalizing([$first->id, $second->id], array_column($response->json('data'), 'id'));
    }

    #[Test]
    public function list_requires_the_accept_header()
    {
        $this->get(self::LIST_URL, ['Accept' => ''])->assertStatus(400);
    }

    #[Test]
    public function list_also_works_for_an_authenticated_user()
    {
        Course::factory()->count(2)->create();

        $response = $this->actingAs($this->authenticatedUser(RoleNames::STUDENT->value))
            ->getJson(self::LIST_URL, self::GUEST_HEADERS + ['Authorization' => 'Bearer fake_jwt']);

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    #[Test]
    public function show_returns_an_active_course_to_a_guest()
    {
        $course = Course::factory()->create(['is_active' => true]);

        $response = $this->getJson(self::SHOW_URL . $course->id, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertSame($course->id, $response->json('data.id'));
        $this->assertSame($course->instructor->name, $response->json('data.instructor_name'));
        $this->assertSame($course->training->entity->name, $response->json('data.entity'));
        $this->assertNull($response->json('data.exam'));
    }

    #[Test]
    public function show_hides_an_inactive_course_with_the_same_not_found_response_as_a_missing_one()
    {
        $inactive = Course::factory()->create(['is_active' => false]);

        $inactiveResponse = $this->getJson(self::SHOW_URL . $inactive->id, self::GUEST_HEADERS);
        $missingResponse = $this->getJson(self::SHOW_URL . '999999', self::GUEST_HEADERS);

        $inactiveResponse->assertStatus(404);
        $missingResponse->assertStatus(404);
        $this->assertSame(
            str_replace('999999', (string) $inactive->id, $missingResponse->json('data.message')),
            $inactiveResponse->json('data.message')
        );
    }

    #[Test]
    public function show_returns_not_found_for_a_non_numeric_id()
    {
        $this->getJson(self::SHOW_URL . 'abc', self::GUEST_HEADERS)->assertStatus(404);
    }

    #[Test]
    public function most_acquired_ranks_only_active_courses_for_a_guest()
    {
        $active = Course::factory()->create(['is_active' => true]);
        $inactive = Course::factory()->create(['is_active' => false]);
        $buyer = User::factory()->create();
        $this->acquire($buyer, $active);
        $this->acquire($buyer, $inactive);

        $response = $this->getJson(self::MOST_ACQUIRED_URL . '?time_range=month', self::GUEST_HEADERS);

        $response->assertStatus(200);
        $response->assertJsonStructure(['data' => ['*' => ['id', 'name', 'courses_acquired']]]);
        $this->assertSame([$active->id => 1], collect($response->json('data'))->pluck('courses_acquired', 'id')->all());
    }

    #[Test]
    public function most_acquired_requires_time_range()
    {
        $this->getJson(self::MOST_ACQUIRED_URL, self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson(self::MOST_ACQUIRED_URL . '?perPage=5', self::GUEST_HEADERS)->assertStatus(422);
    }

    public static function mostAcquiredIntegerOrArrayFields(): array
    {
        return [
            'supervisor_id' => ['supervisor_id'],
            'entity_id' => ['entity_id'],
        ];
    }

    #[Test]
    #[DataProvider('mostAcquiredIntegerOrArrayFields')]
    public function most_acquired_accepts_an_integer_or_an_array_of_integers(string $field)
    {
        $url = self::MOST_ACQUIRED_URL . '?time_range=month';

        $this->getJson("$url&$field=1", self::GUEST_HEADERS)->assertStatus(200);
        $this->getJson("$url&{$field}[]=1&{$field}[]=2", self::GUEST_HEADERS)->assertStatus(200);
    }

    #[Test]
    #[DataProvider('mostAcquiredIntegerOrArrayFields')]
    public function most_acquired_rejects_a_non_integer_or_an_array_with_a_non_integer(string $field)
    {
        $url = self::MOST_ACQUIRED_URL . '?time_range=month';

        $this->getJson("$url&$field=abc", self::GUEST_HEADERS)->assertStatus(422);
        $this->getJson("$url&{$field}[]=1&{$field}[]=abc", self::GUEST_HEADERS)->assertStatus(422);
    }

    #[Test]
    public function most_acquired_ignores_tenant_and_customer_sent_by_the_client()
    {
        $course = Course::factory()->create();
        $this->acquire(User::factory()->create(), $course);

        $response = $this->getJson(self::MOST_ACQUIRED_URL . '?time_range=month&tenant_id=999&customer_id=999', self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertSame([$course->id => 1], collect($response->json('data'))->pluck('courses_acquired', 'id')->all());
    }

    #[Test]
    public function most_acquired_rejects_per_page_above_the_limit()
    {
        $this->getJson(self::MOST_ACQUIRED_URL . '?time_range=month&perPage=51', self::GUEST_HEADERS)->assertStatus(422);
    }

    #[Test]
    public function authenticated_most_acquired_still_includes_inactive_courses()
    {
        $inactive = Course::factory()->create(['is_active' => false]);
        $this->acquire(User::factory()->create(), $inactive);

        $response = $this->actingAs($this->authenticatedUser(RoleNames::ADMIN->value))->getJson(
            '/api/courses/most-acquired-courses?time_range=month',
            self::GUEST_HEADERS + ['Authorization' => 'Bearer fake_jwt']
        );

        $response->assertStatus(200);
        $this->assertSame([$inactive->id => 1], collect($response->json('data'))->pluck('courses_acquired', 'id')->all());
    }

    #[Test]
    public function show_exposes_the_name_of_an_active_final_exam()
    {
        $course = Course::factory()->create(['is_active' => true]);
        $exam = Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => true]);

        $response = $this->getJson(self::SHOW_URL . $course->id, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertSame($exam->name, $response->json('data.exam'));
    }

    #[Test]
    public function show_hides_the_name_of_an_inactive_final_exam()
    {
        $course = Course::factory()->create(['is_active' => true]);
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => false]);

        $response = $this->getJson(self::SHOW_URL . $course->id, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertNull($response->json('data.exam'));
    }

    #[Test]
    public function show_ignores_exam_active_sent_by_the_client()
    {
        $course = Course::factory()->create(['is_active' => true]);
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => null, 'is_active' => false]);

        $response = $this->getJson(self::SHOW_URL . $course->id . '?exam_active=0', self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertNull($response->json('data.exam'));
    }

    #[Test]
    public function show_does_not_report_a_node_exam_as_the_final_exam()
    {
        $course = Course::factory()->create(['is_active' => true]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => $node->id, 'is_active' => true]);

        $response = $this->getJson(self::SHOW_URL . $course->id, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertNull($response->json('data.exam'));
    }

    #[Test]
    public function list_exposes_only_the_names_of_active_final_exams()
    {
        $withActive = Course::factory()->create(['is_active' => true]);
        $withInactive = Course::factory()->create(['is_active' => true]);
        $activeExam = Exam::factory()->create(['course_id' => $withActive->id, 'node_id' => null, 'is_active' => true]);
        Exam::factory()->create(['course_id' => $withInactive->id, 'node_id' => null, 'is_active' => false]);

        $response = $this->getJson(self::LIST_URL . '?exam_active=0', self::GUEST_HEADERS);

        $response->assertStatus(200);
        $exams = collect($response->json('data'))->pluck('exam', 'id');
        $this->assertSame($activeExam->name, $exams[$withActive->id]);
        $this->assertNull($exams[$withInactive->id]);
    }

    #[Test]
    public function show_exposes_the_entity_name_and_the_node_exam_names_only_when_active()
    {
        $course = Course::factory()->create(['is_active' => true]);
        $withActive = Node::factory()->create(['course_id' => $course->id, 'order' => 1]);
        $withInactive = Node::factory()->create(['course_id' => $course->id, 'order' => 2]);
        $withoutExam = Node::factory()->create(['course_id' => $course->id, 'order' => 3]);
        $activeExam = Exam::factory()->create(['course_id' => null, 'node_id' => $withActive->id, 'is_active' => true]);
        Exam::factory()->create(['course_id' => null, 'node_id' => $withInactive->id, 'is_active' => false]);

        $response = $this->getJson(self::SHOW_URL . $course->id, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertSame($course->training->entity->name, $response->json('data.entity'));
        $exams = collect($response->json('data.nodes'))->pluck('exam', 'id');
        $this->assertSame($activeExam->name, $exams[$withActive->id]);
        $this->assertNull($exams[$withInactive->id]);
        $this->assertNull($exams[$withoutExam->id]);
    }

    #[Test]
    public function list_exposes_the_entity_name_and_hides_inactive_node_exam_names()
    {
        $course = Course::factory()->create(['is_active' => true]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        Exam::factory()->create(['course_id' => null, 'node_id' => $node->id, 'is_active' => false]);

        $response = $this->getJson(self::LIST_URL, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertSame($course->training->entity->name, $response->json('data.0.entity'));
        $this->assertNull($response->json('data.0.nodes.0.exam'));
    }

    #[Test]
    public function show_hides_the_exam_name_of_an_inactive_dependency()
    {
        $dependency = Course::factory()->create(['is_active' => true]);
        Exam::factory()->create(['course_id' => $dependency->id, 'node_id' => null, 'is_active' => false]);
        $course = Course::factory()->create(['is_active' => true, 'course_dependency_id' => $dependency->id]);

        $response = $this->getJson(self::SHOW_URL . $course->id, self::GUEST_HEADERS);

        $response->assertStatus(200);
        $this->assertNull($response->json('data.dependency.exam'));
    }
}
