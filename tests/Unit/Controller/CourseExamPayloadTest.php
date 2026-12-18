<?php

namespace Controller;

use App\Enums\RoleNames;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Node;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseExamPayloadTest extends TestCase
{
    private const HEADERS = ['Accept' => 'application/json', 'Authorization' => 'Bearer fake_jwt'];

    private const EXAM_FIELDS = [
        'id', 'name', 'description', 'created_by', 'node_id', 'course_id',
        'duration_minutes', 'passing_score', 'max_attempts', 'is_active',
        'created_at', 'updated_at',
    ];

    private function activeCourse(): Course
    {
        return Course::factory()->create(['is_active' => true]);
    }

    private function finalExam(Course $course, bool $active): Exam
    {
        return Exam::factory()->create([
            'course_id' => $course->id,
            'node_id' => null,
            'is_active' => $active,
        ]);
    }

    // ------------------------------------------------------------ (a) prova final ativa

    #[Test]
    public function show_returns_the_exam_fields_when_the_course_has_an_active_final_exam(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->activeCourse();
        $exam = $this->finalExam($course, true);

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $response->assertJsonStructure(['data' => ['exam' => self::EXAM_FIELDS]]);
        $response->assertJsonPath('data.exam.id', $exam->id);
        $response->assertJsonPath('data.exam.name', $exam->name);
        $response->assertJsonPath('data.exam.course_id', $course->id);
        $response->assertJsonPath('data.exam.node_id', null);
        $response->assertJsonPath('data.exam.is_active', true);
    }

    // ------------------------------------------------------------ (b) sem prova / só inativa

    #[Test]
    public function show_returns_null_exam_when_the_course_has_no_exam(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->activeCourse();

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $this->assertArrayHasKey('exam', $response->json('data'));
        $response->assertJsonPath('data.exam', null);
    }

    #[Test]
    public function show_returns_null_exam_when_the_course_only_has_an_inactive_exam(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->activeCourse();
        $this->finalExam($course, false);

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $response->assertJsonPath('data.exam', null);
    }

    // ------------------------------------------------------------ (c) ativa e inativa

    #[Test]
    public function show_returns_the_active_exam_when_the_course_has_active_and_inactive_exams(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->activeCourse();
        // a inativa é criada depois de propósito, para não depender da ordem de inserção
        $active = $this->finalExam($course, true);
        $this->finalExam($course, false);

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $response->assertJsonPath('data.exam.id', $active->id);
        $response->assertJsonPath('data.exam.is_active', true);
    }

    // ------------------------------------------------------------ (d) prova de módulo

    #[Test]
    public function show_does_not_treat_a_module_exam_as_the_course_final_exam(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->activeCourse();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $moduleExam = Exam::factory()->create([
            'course_id' => $course->id,
            'node_id' => $node->id,
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $response->assertJsonPath('data.exam', null);
        $response->assertJsonPath('data.nodes.0.id', $node->id);
        $this->assertNotNull($moduleExam->id);
    }

    // ------------------------------------------------------------ (e) fluxo do aluno

    #[Test]
    public function enrolled_student_receives_the_exam_and_can_open_it(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = $this->activeCourse();
        $exam = $this->finalExam($course, true);
        $course->instructor->update(['tenant_id' => $student->tenant_id]);
        $course->users()->attach($student->id);

        $courseResponse = $this->actingAs($student)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $courseResponse->assertOk();
        $examId = $courseResponse->json('data.exam.id');
        $this->assertSame($exam->id, $examId);

        $examResponse = $this->actingAs($student)->getJson("/api/exams/{$examId}", self::HEADERS);

        $examResponse->assertOk();
        $examResponse->assertJsonPath('data.id', $exam->id);
    }

    #[Test]
    public function student_never_receives_an_inactive_exam_in_the_course_payload(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = $this->activeCourse();
        $this->finalExam($course, false);
        $course->instructor->update(['tenant_id' => $student->tenant_id]);
        $course->users()->attach($student->id);

        $response = $this->actingAs($student)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $response->assertJsonPath('data.exam', null);
    }

    #[Test]
    public function not_enrolled_student_cannot_open_the_exam_even_knowing_its_id(): void
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = $this->activeCourse();
        $exam = $this->finalExam($course, true);

        $this->actingAs($student)->getJson("/api/exams/{$exam->id}", self::HEADERS)->assertForbidden();
    }

    // ------------------------------------------------------------ (f) sem N+1

    private function examQueriesOnList(int $courses): int
    {
        Course::query()->forceDelete();
        Exam::query()->forceDelete();

        for ($i = 0; $i < $courses; $i++) {
            $course = $this->activeCourse();
            $this->finalExam($course, true);
            $this->finalExam($course, false);
        }

        $user = $this->authenticatedUser();
        $queries = 0;
        DB::listen(function ($query) use (&$queries) {
            if (preg_match('/from [`"]?exams[`"]?/i', $query->sql)) {
                $queries++;
            }
        });

        $this->actingAs($user)->getJson('/api/courses/list?perPage=50', self::HEADERS)->assertOk();

        return $queries;
    }

    #[Test]
    public function list_returns_the_exam_of_each_course_without_n_plus_one(): void
    {
        $few = $this->examQueriesOnList(2);
        $many = $this->examQueriesOnList(8);

        $this->assertGreaterThan(0, $few);
        $this->assertSame($few, $many, 'O total de consultas a exams cresceu com o número de cursos (N+1).');
    }

    #[Test]
    public function list_returns_exam_per_course_with_null_when_there_is_no_active_exam(): void
    {
        $user = $this->authenticatedUser();
        $withActive = $this->activeCourse();
        $withInactive = $this->activeCourse();
        $without = $this->activeCourse();
        $exam = $this->finalExam($withActive, true);
        $this->finalExam($withInactive, false);

        $response = $this->actingAs($user)->getJson('/api/courses/list?perPage=50', self::HEADERS);

        $response->assertOk();
        $exams = collect($response->json('data'))->pluck('exam', 'id');
        $this->assertSame($exam->id, $exams[$withActive->id]['id']);
        $this->assertNull($exams[$withInactive->id]);
        $this->assertNull($exams[$without->id]);
    }

    // ------------------------------------------------------------ (g) resto do payload

    #[Test]
    public function show_keeps_the_rest_of_the_payload_unchanged(): void
    {
        $user = $this->authenticatedUser();
        $course = $this->activeCourse();
        $this->finalExam($course, true);

        $response = $this->actingAs($user)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertOk();
        $response->assertJsonStructure(['data' => [
            'id', 'name', 'price', 'workload', 'thumbnail_path', 'video_path',
            'certificate_validity_months', 'dependency', 'training', 'nodes', 'exam',
            'lessons_count', 'created_by', 'instructor', 'supervisor',
            'created_at', 'updated_at',
        ]]);
        $response->assertJsonPath('data.id', $course->id);
        $response->assertJsonPath('data.name', $course->name);
        $response->assertJsonPath('data.lessons_count', 0);
    }
}
