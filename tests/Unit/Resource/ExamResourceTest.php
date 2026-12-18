<?php

namespace Resource;

use App\Enums\RoleNames;
use App\Http\Resources\ExamResource;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamQuestion;
use App\Models\User;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamResourceTest extends TestCase
{
    private function render(Exam $exam, ?User $viewer): array
    {
        // Os resources aninhados são serializados com o request do container,
        // então o usuário precisa estar nele (em HTTP real é o mesmo request).
        $request = $this->app->make('request');
        $request->setUserResolver(fn () => $viewer);

        return (new ExamResource($exam->fresh()))->toResponse($request)->getData(true)['data'];
    }

    private function attempt(Exam $exam, User $user, int $number = 1): ExamAttempt
    {
        return ExamAttempt::factory()->create([
            'exam_id' => $exam->id,
            'user_id' => $user->id,
            'attempt_number' => $number,
        ]);
    }

    #[Test]
    public function it_omits_the_correct_answer_of_the_questions_for_student(): void
    {
        $exam = Exam::factory()->create(['course_id' => Course::factory()->create()->id]);
        ExamQuestion::factory()->count(2)->create(['exam_id' => $exam->id]);

        $data = $this->render($exam, $this->authenticatedUser(RoleNames::STUDENT->value));

        $this->assertCount(2, $data['examQuestion']);
        foreach ($data['examQuestion'] as $question) {
            $this->assertArrayNotHasKey('correct_answer', $question);
        }
    }

    #[Test]
    public function it_returns_the_correct_answer_of_the_questions_for_admin(): void
    {
        $exam = Exam::factory()->create(['course_id' => Course::factory()->create()->id]);
        ExamQuestion::factory()->count(2)->create(['exam_id' => $exam->id]);

        $data = $this->render($exam, $this->authenticatedUser(RoleNames::ADMIN->value));

        $this->assertCount(2, $data['examQuestion']);
        foreach ($data['examQuestion'] as $question) {
            $this->assertArrayHasKey('correct_answer', $question);
        }
    }

    #[Test]
    public function it_returns_only_the_attempts_of_the_student_himself(): void
    {
        $exam = Exam::factory()->create(['course_id' => Course::factory()->create()->id]);
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $own = $this->attempt($exam, $student);
        $this->attempt($exam, User::factory()->create(), 2);
        $this->attempt($exam, User::factory()->create(), 3);

        $data = $this->render($exam, $student);

        $this->assertCount(1, $data['examAttempts']);
        $this->assertSame($own->id, $data['examAttempts'][0]['id']);
        $this->assertSame($student->id, $data['examAttempts'][0]['user_id']);
    }

    #[Test]
    public function it_returns_an_empty_list_of_attempts_when_the_student_has_none(): void
    {
        $exam = Exam::factory()->create(['course_id' => Course::factory()->create()->id]);
        $this->attempt($exam, User::factory()->create());

        $data = $this->render($exam, $this->authenticatedUser(RoleNames::STUDENT->value));

        $this->assertSame([], $data['examAttempts']);
    }

    #[Test]
    public function it_returns_all_the_attempts_for_admin(): void
    {
        $exam = Exam::factory()->create(['course_id' => Course::factory()->create()->id]);
        $this->attempt($exam, User::factory()->create(), 1);
        $this->attempt($exam, User::factory()->create(), 2);

        $data = $this->render($exam, $this->authenticatedUser(RoleNames::ADMIN->value));

        $this->assertCount(2, $data['examAttempts']);
    }

    #[Test]
    public function it_returns_the_attempts_as_a_list_and_not_as_an_object(): void
    {
        $exam = Exam::factory()->create(['course_id' => Course::factory()->create()->id]);
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $this->attempt($exam, User::factory()->create(), 1);
        $this->attempt($exam, $student, 2);

        $data = $this->render($exam, $student);

        $this->assertTrue(array_is_list($data['examAttempts']));
    }
}
