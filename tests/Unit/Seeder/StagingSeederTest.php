<?php

namespace Seeder;

use App\Actions\Implementation\IsToCompleteCourseAction;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Enums\Payment\PaymentMethod;
use App\Enums\Payment\PaymentStatus;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Payment;
use App\Models\Tenant;
use App\Models\Trail;
use App\Models\User;
use App\Repositories\Contracts\Exam\ExamRepositoryInterface;
use Database\Seeders\StagingSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class StagingSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        putenv('STAGING_SEED_PASSWORD=staging-secret');
        $_ENV['STAGING_SEED_PASSWORD'] = 'staging-secret';

        // O seeder pressupoe tenants ja criados (BaseTablesSeeder): Trainer e Student sempre tem tenant.
        Tenant::factory()->create();
    }

    protected function tearDown(): void
    {
        putenv('STAGING_SEED_PASSWORD');
        unset($_ENV['STAGING_SEED_PASSWORD']);

        parent::tearDown();
    }

    private function counts(): array
    {
        return [
            'users' => User::count(),
            'courses' => Course::count(),
            'exams' => Exam::count(),
            'questions' => ExamQuestion::count(),
            'enrollments' => DB::table('user_has_courses')->count(),
            'payments' => Payment::count(),
            'trail_courses' => DB::table('trail_has_courses')->count(),
        ];
    }

    #[Test]
    public function it_does_nothing_without_the_seed_password()
    {
        putenv('STAGING_SEED_PASSWORD');
        unset($_ENV['STAGING_SEED_PASSWORD']);
        $before = $this->counts();

        $this->seed(StagingSeeder::class);

        $this->assertSame($before, $this->counts());
        $this->assertNull(User::where('email', 'student@staging.test')->first());
    }

    #[Test]
    public function it_fails_instead_of_creating_users_without_tenant_when_no_tenant_exists()
    {
        DB::table('tenants')->delete();

        try {
            $this->seed(StagingSeeder::class);
            $this->fail('Expected ModelNotFoundException was not thrown.');
        } catch (ModelNotFoundException) {
            $this->assertNull(User::where('email', 'trainer@staging.test')->first());
            $this->assertNull(User::where('email', 'student@staging.test')->first());
        }
    }

    #[Test]
    public function it_gives_trainer_and_student_a_tenant_and_admin_none()
    {
        $this->seed(StagingSeeder::class);

        $this->assertNull(User::where('email', 'admin@staging.test')->first()->tenant_id);
        $this->assertNotNull(User::where('email', 'trainer@staging.test')->first()->tenant_id);
        $this->assertNotNull(User::where('email', 'student@staging.test')->first()->tenant_id);
    }

    #[Test]
    public function it_is_idempotent()
    {
        $this->seed(StagingSeeder::class);
        $first = $this->counts();

        $this->seed(StagingSeeder::class);

        $this->assertSame($first, $this->counts());
        $this->assertSame(9, $first['exams']);
        $this->assertSame(36, $first['questions']);
    }

    #[Test]
    public function it_creates_the_three_users_with_their_roles_and_the_configured_password()
    {
        $this->seed(StagingSeeder::class);

        foreach (['admin' => 'Admin', 'trainer' => 'Trainer', 'student' => 'Student'] as $alias => $role) {
            $user = User::where('email', "{$alias}@staging.test")->firstOrFail();

            $this->assertTrue($user->hasRole($role));
            $this->assertNotNull($user->email_verified_at);
            $this->assertTrue(password_verify('staging-secret', $user->password));
        }
    }

    #[Test]
    public function the_trainer_owns_three_courses_with_two_modules_each()
    {
        $this->seed(StagingSeeder::class);
        $trainer = User::where('email', 'trainer@staging.test')->firstOrFail();

        $courses = Course::where('instructor_id', $trainer->id)->withCount('nodes')->get()->keyBy('name');

        $this->assertSame(
            ['Curso 11', 'Curso 2', 'Curso 23'],
            $courses->keys()->sort()->values()->all()
        );
        $this->assertSame(0.0, (float) $courses['Curso 2']->price);
        $this->assertSame(300.0, (float) $courses['Curso 11']->price);
        $this->assertSame(0.0, (float) $courses['Curso 23']->price);
        $courses->each(fn ($course) => $this->assertSame(2, $course->nodes_count));
    }

    #[Test]
    public function the_student_is_enrolled_in_the_first_two_courses_only()
    {
        $this->seed(StagingSeeder::class);
        $student = User::where('email', 'student@staging.test')->firstOrFail();

        $enrolled = DB::table('user_has_courses')
            ->join('courses', 'courses.id', '=', 'user_has_courses.course_id')
            ->where('user_has_courses.user_id', $student->id)
            ->pluck('courses.name')
            ->sort()->values()->all();

        $this->assertSame(['Curso 11', 'Curso 2'], $enrolled);
    }

    #[Test]
    public function enrollments_are_backed_by_approved_payments()
    {
        $this->seed(StagingSeeder::class);
        $student = User::where('email', 'student@staging.test')->firstOrFail();

        $free = Payment::whereHas('course', fn ($q) => $q->where('name', 'Curso 2'))
            ->where('user_id', $student->id)->firstOrFail();
        $paid = Payment::whereHas('course', fn ($q) => $q->where('name', 'Curso 11'))
            ->where('user_id', $student->id)->firstOrFail();

        $this->assertSame(PaymentMethod::FREE, $free->payment_method);
        $this->assertSame(PaymentMethod::CREDIT, $paid->payment_method);
        $this->assertSame(PaymentStatus::APPROVED, $free->status);
        $this->assertSame(PaymentStatus::APPROVED, $paid->status);

        $this->assertSame(
            $paid->id,
            (int) DB::table('user_has_courses')
                ->where('user_id', $student->id)
                ->where('course_id', $paid->course_id)
                ->value('payment_id')
        );
    }

    #[Test]
    public function the_trail_holds_the_two_enrolled_courses_in_order()
    {
        $this->seed(StagingSeeder::class);

        $trail = Trail::where('name', 'Curso 76')->firstOrFail();

        $this->assertSame(
            ['Curso 2', 'Curso 11'],
            $trail->courses->pluck('name')->all()
        );
    }

    #[Test]
    public function every_exam_is_linked_to_a_module_or_a_course_but_never_both()
    {
        $this->seed(StagingSeeder::class);

        $this->assertSame(0, Exam::whereNotNull('node_id')->whereNotNull('course_id')->count());
        $this->assertSame(0, Exam::whereNull('node_id')->whereNull('course_id')->count());
        $this->assertSame(3, Exam::whereNotNull('course_id')->count());
        $this->assertSame(6, Exam::whereNotNull('node_id')->count());
    }

    #[Test]
    public function every_exam_has_four_simple_choice_questions_of_25_points_and_a_75_passing_score()
    {
        $this->seed(StagingSeeder::class);

        Exam::with('examQuestions')->get()->each(function (Exam $exam) {
            $this->assertSame(75, (int) $exam->passing_score);
            $this->assertCount(4, $exam->examQuestions);
            $this->assertSame(100, (int) $exam->examQuestions->sum('score'));

            $exam->examQuestions->each(function (ExamQuestion $question) {
                $this->assertSame('simple_choice', $question->question_type->value);
                $this->assertSame(25, (int) $question->score);
            });
        });
    }

    #[Test]
    public function questions_use_an_indexed_option_list_and_mark_only_the_correct_one_with_c()
    {
        $this->seed(StagingSeeder::class);

        ExamQuestion::all()->each(function (ExamQuestion $question) {
            $this->assertSame(range(0, 3), array_keys($question->options));
            $this->assertIsInt($question->correct_answer);
            $this->assertArrayHasKey($question->correct_answer, $question->options);

            foreach ($question->options as $index => $text) {
                $this->assertSame($index === $question->correct_answer, str_ends_with($text, '(C)'));
            }
        });
    }

    #[Test]
    public function the_grading_passes_with_the_correct_answers_and_fails_with_wrong_ones()
    {
        $this->seed(StagingSeeder::class);
        $exam = Exam::where('name', 'Prova Final — Curso 11')->firstOrFail();
        $action = new IsToCompleteCourseAction();
        $repository = $this->app->make(ExamRepositoryInterface::class);

        $correct = $exam->examQuestions->mapWithKeys(fn ($q) => [$q->id => $q->correct_answer])->all();
        $wrong = $exam->examQuestions->mapWithKeys(fn ($q) => [$q->id => ($q->correct_answer + 1) % 4])->all();

        $passed = $action->courseCompleteInExamAttempt(
            ExamAttemptServiceDTO::fromArray(['exam_id' => $exam->id, 'answers' => json_encode($correct)]),
            $repository
        );
        $failed = $action->courseCompleteInExamAttempt(
            ExamAttemptServiceDTO::fromArray(['exam_id' => $exam->id, 'answers' => json_encode($wrong)]),
            $repository
        );

        $this->assertSame(100, $passed['score']);
        $this->assertTrue($passed['passed']);
        $this->assertSame(0, $failed['score']);
        $this->assertFalse($failed['passed']);
    }
}
