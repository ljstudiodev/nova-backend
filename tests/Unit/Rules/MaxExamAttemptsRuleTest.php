<?php

namespace Tests\Unit\Rules;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\User;
use App\Rules\ExamAttemptsMaxRule;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MaxExamAttemptsRuleTest extends TestCase
{
    private function getErrors(array $data): array
    {
        $errors = [];
        (new ExamAttemptsMaxRule())
            ->setData($data)
            ->validate('attempt_number', null, function ($msg) use (&$errors) {
                $errors[] = $msg;
            });
        return $errors;
    }

    #[Test]
    public function it_passes_when_next_attempt_equals_max_attempts()
    {
        $exam = Exam::factory()->create(['max_attempts' => 3]);
        $user = User::factory()->create();
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 1]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 2]);

        $this->assertEmpty($this->getErrors(['exam_id' => $exam->id, 'user_id' => $user->id]));
    }

    #[Test]
    public function it_passes_when_next_attempt_is_below_max_attempts()
    {
        $exam = Exam::factory()->create(['max_attempts' => 3]);
        $user = User::factory()->create();
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 1]);

        $this->assertEmpty($this->getErrors(['exam_id' => $exam->id, 'user_id' => $user->id]));
    }

    #[Test]
    public function it_passes_when_no_previous_attempt_exists()
    {
        $exam = Exam::factory()->create(['max_attempts' => 3]);
        $user = User::factory()->create();

        $this->assertEmpty($this->getErrors(['exam_id' => $exam->id, 'user_id' => $user->id]));
    }

    #[Test]
    public function it_fails_when_next_attempt_exceeds_max_attempts()
    {
        $exam = Exam::factory()->create(['max_attempts' => 3]);
        $user = User::factory()->create();
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 1]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 2]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 3]);

        $errors = $this->getErrors(['exam_id' => $exam->id, 'user_id' => $user->id]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Maximum number of attempts reached', $errors[0]);
    }

    #[Test]
    public function it_resolves_exam_id_from_the_existing_exam_attempt_when_not_in_data()
    {
        $exam = Exam::factory()->create(['max_attempts' => 3]);
        $user = User::factory()->create();
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 1]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 2]);
        $examAttempt = ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $user->id, 'attempt_number' => 3]);

        $errors = $this->getErrors(['id' => $examAttempt->id, 'user_id' => $user->id]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Maximum number of attempts reached', $errors[0]);
    }

    #[Test]
    public function it_passes_when_exam_id_cannot_be_resolved()
    {
        $this->assertEmpty($this->getErrors([]));
    }

    #[Test]
    public function it_passes_when_exam_does_not_exist()
    {
        $this->assertEmpty($this->getErrors(['exam_id' => 999999]));
    }

    #[Test]
    public function it_passes_when_referenced_exam_attempt_does_not_exist()
    {
        $this->assertEmpty($this->getErrors(['id' => 999999]));
    }

    // ---- Escopo por usuário: o limite é por usuário, não global do exame ----

    #[Test]
    public function it_does_not_block_a_different_user_who_never_attempted_the_exam()
    {
        $exam = Exam::factory()->create(['max_attempts' => 1]);
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $userA->id, 'attempt_number' => 1]);

        // Usuário B nunca tentou esse exame — não deveria ser afetado pelo limite do usuário A.
        $this->assertEmpty($this->getErrors(['exam_id' => $exam->id, 'user_id' => $userB->id]));
    }

    #[Test]
    public function it_blocks_the_same_user_after_exhausting_their_own_attempts()
    {
        $exam = Exam::factory()->create(['max_attempts' => 1]);
        $userA = User::factory()->create();

        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $userA->id, 'attempt_number' => 1]);

        $errors = $this->getErrors(['exam_id' => $exam->id, 'user_id' => $userA->id]);

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('Maximum number of attempts reached', $errors[0]);
    }

    #[Test]
    public function it_counts_attempts_per_user_independently_when_multiple_users_share_the_exam()
    {
        $exam = Exam::factory()->create(['max_attempts' => 3]);
        $userA = User::factory()->create();
        $userB = User::factory()->create();

        // Usuário A já esgotou o limite.
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $userA->id, 'attempt_number' => 1]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $userA->id, 'attempt_number' => 2]);
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $userA->id, 'attempt_number' => 3]);

        // Usuário B fez só uma tentativa — ainda tem margem.
        ExamAttempt::factory()->create(['exam_id' => $exam->id, 'user_id' => $userB->id, 'attempt_number' => 1]);

        $this->assertNotEmpty($this->getErrors(['exam_id' => $exam->id, 'user_id' => $userA->id]));
        $this->assertEmpty($this->getErrors(['exam_id' => $exam->id, 'user_id' => $userB->id]));
    }
}
