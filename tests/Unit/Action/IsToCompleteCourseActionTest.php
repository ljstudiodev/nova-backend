<?php

namespace Action;

use App\Actions\Implementation\IsToCompleteCourseAction;
use App\DTO\Service\Exam\ExamAttemptServiceDTO;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamQuestion;
use App\Models\Lesson;
use App\Models\Node;
use App\Models\User;
use App\Models\UserProgress;
use App\Repositories\Implementation\Exam\ExamRepository;
use App\Repositories\Implementation\User\UserProgressRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IsToCompleteCourseActionTest extends TestCase
{
    private IsToCompleteCourseAction $action;
    private UserProgressRepository $userProgressRepository;
    private ExamRepository $examRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->action = new IsToCompleteCourseAction();
        $this->userProgressRepository = app()->make(UserProgressRepository::class);
        $this->examRepository = app()->make(ExamRepository::class);
    }

    #[Test]
    public function it_returns_true_when_all_lessons_are_completed_and_course_has_no_exam()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson1 = Lesson::factory()->create(['node_id' => $node->id]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node->id]);
        $user = User::factory()->create();

        $progress1 = UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson1->id,
            'is_completed' => true,
        ]);
        UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson2->id,
            'is_completed' => true,
        ]);

        $result = $this->action->courseCompleteInUserProgress($progress1, $this->userProgressRepository);

        $this->assertTrue($result);
    }

    #[Test]
    public function it_returns_false_when_not_every_lesson_of_the_course_has_a_progress_record()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson1 = Lesson::factory()->create(['node_id' => $node->id]);
        Lesson::factory()->create(['node_id' => $node->id]); // segunda lesson, sem UserProgress
        $user = User::factory()->create();

        $progress1 = UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson1->id,
            'is_completed' => true,
        ]);

        $result = $this->action->courseCompleteInUserProgress($progress1, $this->userProgressRepository);

        $this->assertFalse($result);
    }

    #[Test]
    public function it_returns_false_when_a_lesson_progress_is_not_completed()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson1 = Lesson::factory()->create(['node_id' => $node->id]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node->id]);
        $user = User::factory()->create();

        $progress1 = UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson1->id,
            'is_completed' => true,
        ]);
        UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson2->id,
            'is_completed' => false,
        ]);

        $result = $this->action->courseCompleteInUserProgress($progress1, $this->userProgressRepository);

        $this->assertFalse($result);
    }

    #[Test]
    public function it_returns_false_when_course_has_an_exam_even_if_all_lessons_are_completed()
    {
        $course = Course::factory()->create();
        Exam::factory()->create(['course_id' => $course->id, 'node_id' => null]);
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);
        $user = User::factory()->create();

        $progress = UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'is_completed' => true,
        ]);

        $result = $this->action->courseCompleteInUserProgress($progress, $this->userProgressRepository);

        $this->assertFalse($result);
    }

    #[Test]
    public function it_does_not_crash_and_still_returns_true_when_course_is_soft_deleted()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson1 = Lesson::factory()->create(['node_id' => $node->id]);
        $lesson2 = Lesson::factory()->create(['node_id' => $node->id]);
        $user = User::factory()->create();

        $progress1 = UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson1->id,
            'is_completed' => true,
        ]);
        UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson2->id,
            'is_completed' => true,
        ]);

        $course->delete();

        // aluno já matriculado continua completando o curso mesmo depois do soft delete,
        // sem estourar erro ao carregar o curso via ->course()->withTrashed()->first()
        $result = $this->action->courseCompleteInUserProgress($progress1, $this->userProgressRepository);

        $this->assertTrue($result);
    }

    #[Test]
    public function it_ignores_progress_the_user_has_in_other_courses()
    {
        $course = Course::factory()->create();
        $node = Node::factory()->create(['course_id' => $course->id]);
        $lesson = Lesson::factory()->create(['node_id' => $node->id]);
        $user = User::factory()->create();

        $progress = UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
            'is_completed' => true,
        ]);

        // progresso incompleto do mesmo usuário, mas em outro curso: não deve contar aqui.
        $otherLesson = Lesson::factory()->create();
        UserProgress::factory()->create([
            'user_id' => $user->id,
            'lesson_id' => $otherLesson->id,
            'is_completed' => false,
        ]);

        $result = $this->action->courseCompleteInUserProgress($progress, $this->userProgressRepository);

        $this->assertTrue($result);
    }

    #[Test]
    public function it_computes_score_and_passed_true_using_dto_exam_id_when_exam_id_param_is_null()
    {
        $exam = Exam::factory()->create(['passing_score' => 30]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 50]);

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
        ]);

        $result = $this->action->courseCompleteInExamAttempt($dto, $this->examRepository, null);

        $this->assertEquals(50, $result['score']);
        $this->assertTrue($result['passed']);
    }

    #[Test]
    public function it_uses_the_given_exam_id_param_instead_of_the_dto_exam_id()
    {
        $exam = Exam::factory()->create(['passing_score' => 10]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 20]);

        // dto->exam_id fica null de propósito, simulando o payload de update (campo 'prohibited' na request real).
        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => null,
            'answers' => json_encode([$question->id => [1]]),
        ]);

        $result = $this->action->courseCompleteInExamAttempt($dto, $this->examRepository, $exam->id);

        $this->assertEquals(20, $result['score']);
        $this->assertTrue($result['passed']);
    }

    #[Test]
    public function it_computes_passed_false_when_score_is_below_the_passing_score()
    {
        $exam = Exam::factory()->create(['passing_score' => 100]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 50]);

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [1]]),
        ]);

        $result = $this->action->courseCompleteInExamAttempt($dto, $this->examRepository, null);

        $this->assertEquals(50, $result['score']);
        $this->assertFalse($result['passed']);
    }

    #[Test]
    public function it_does_not_score_a_wrong_answer()
    {
        $exam = Exam::factory()->create(['passing_score' => 1]);
        $question = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 50]);

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'answers' => json_encode([$question->id => [2]]),
        ]);

        $result = $this->action->courseCompleteInExamAttempt($dto, $this->examRepository, null);

        $this->assertEquals(0, $result['score']);
        $this->assertFalse($result['passed']);
    }

    private function scoreFor(mixed $correctAnswer, mixed $submitted, bool $omitAnswer = false): int
    {
        $exam = Exam::factory()->create(['passing_score' => 1]);
        $question = ExamQuestion::factory()->create([
            'exam_id' => $exam->id,
            'correct_answer' => $correctAnswer,
            'score' => 10,
        ]);

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'answers' => json_encode($omitAnswer ? [] : [$question->id => $submitted]),
        ]);

        return $this->action->courseCompleteInExamAttempt($dto, $this->examRepository, null)['score'];
    }

    public static function equivalentAnswerFormats(): array
    {
        return [
            'lista x lista'                       => [[1], [1]],
            'lista x escalar'                     => [[1], 1],
            'lista x string'                      => [[1], '1'],
            'lista x lista de strings'            => [[1], ['1']],
            'escalar x lista'                     => [1, [1]],
            'escalar x escalar'                   => [1, 1],
            'escalar x string'                    => [1, '1'],
            'multipla escolha fora de ordem'      => [[1, 2], [2, 1]],
            'multipla escolha com strings'        => [[1, 2], ['2', '1']],
            'multipla escolha com repetidos'      => [[1, 2], [1, 2, 2]],
            'primeira alternativa zero lista'     => [[0], [0]],
            'primeira alternativa zero escalar'   => [[0], 0],
            'primeira alternativa zero string'    => [[0], '0'],
            'gabarito zero escalar x lista'       => [0, [0]],
        ];
    }

    public static function differentAnswers(): array
    {
        return [
            'outra alternativa lista'             => [[1], [2]],
            'outra alternativa escalar'           => [[1], 2],
            'outra alternativa string'            => [[1], '2'],
            'resposta parcial'                    => [[1, 2], [1]],
            'resposta com alternativa a mais'     => [[1], [1, 2]],
            'zero contra outra alternativa'       => [[1], [0]],
            'zero escalar contra outra'           => [[1], 0],
            'resposta nao numerica'               => [[1], 'a'],
            'lista com item nao numerico'         => [[1], [1, 'a']],
            'resposta decimal'                    => [[1], 1.5],
            'resposta vazia lista'                => [[1], []],
            'resposta vazia string'               => [[1], ''],
            'resposta null'                       => [[1], null],
        ];
    }

    #[Test]
    #[DataProvider('equivalentAnswerFormats')]
    public function it_scores_the_same_choice_regardless_of_the_answer_format(mixed $correctAnswer, mixed $submitted)
    {
        $this->assertEquals(10, $this->scoreFor($correctAnswer, $submitted));
    }

    #[Test]
    #[DataProvider('differentAnswers')]
    public function it_does_not_score_a_different_or_invalid_answer(mixed $correctAnswer, mixed $submitted)
    {
        $this->assertEquals(0, $this->scoreFor($correctAnswer, $submitted));
    }

    #[Test]
    public function it_does_not_score_a_question_that_was_not_answered()
    {
        $this->assertEquals(0, $this->scoreFor([1], null, omitAnswer: true));
    }

    #[Test]
    public function it_does_not_score_an_unanswered_question_even_when_it_has_no_valid_answer_key()
    {
        $this->assertEquals(0, $this->scoreFor([], null, omitAnswer: true));
        $this->assertEquals(0, $this->scoreFor([], []));
    }

    #[Test]
    public function it_fails_the_exam_when_the_only_question_is_not_answered()
    {
        $exam = Exam::factory()->create(['passing_score' => 10]);
        ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [1], 'score' => 10]);

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'answers' => json_encode([999999 => [1]]),
        ]);

        $result = $this->action->courseCompleteInExamAttempt($dto, $this->examRepository, null);

        $this->assertEquals(0, $result['score']);
        $this->assertFalse($result['passed']);
    }

    #[Test]
    public function it_sums_the_score_of_every_correct_question_in_mixed_formats()
    {
        $exam = Exam::factory()->create(['passing_score' => 20]);
        $q1 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => 1, 'score' => 10]);
        $q2 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [2, 3], 'score' => 10]);
        $q3 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [0], 'score' => 10]);
        $q4 = ExamQuestion::factory()->create(['exam_id' => $exam->id, 'correct_answer' => [4], 'score' => 10]);

        $dto = ExamAttemptServiceDTO::fromArray([
            'exam_id' => $exam->id,
            'answers' => json_encode([
                $q1->id => [1],
                $q2->id => ['3', '2'],
                $q3->id => 0,
                $q4->id => 5,
            ]),
        ]);

        $result = $this->action->courseCompleteInExamAttempt($dto, $this->examRepository, null);

        $this->assertEquals(30, $result['score']);
        $this->assertTrue($result['passed']);
    }
}
