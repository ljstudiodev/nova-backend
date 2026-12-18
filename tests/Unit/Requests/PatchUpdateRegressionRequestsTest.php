<?php

namespace Tests\Unit\Requests;

use App\Models\ExamQuestion;
use App\Models\Tenant;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Regressoes do PATCH que antes respondiam 500 em vez de 422.
 */
class PatchUpdateRegressionRequestsTest extends TestCase
{
    private const HEADERS = [
        'Accept' => 'application/json',
        'Content-Type' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private function patchExamQuestion(ExamQuestion $question, array $body)
    {
        return $this->actingAs($this->authenticatedUser())
            ->patchJson("/api/exam-questions/{$question->id}", $body, self::HEADERS);
    }

    #[Test]
    public function exam_question_patch_without_exam_id_returns_422_instead_of_a_server_error()
    {
        $question = ExamQuestion::factory()->create();

        $response = $this->patchExamQuestion($question, ['score' => 3]);

        $response->assertStatus(422);
        $this->assertEquals($this->missingRequiredField('exam_id'), $response->json('data.message'));
    }

    #[Test]
    public function exam_question_patch_with_null_exam_id_returns_422()
    {
        $question = ExamQuestion::factory()->create();

        $this->patchExamQuestion($question, ['exam_id' => null, 'score' => 3])->assertStatus(422);
    }

    #[Test]
    public function exam_question_patch_updates_only_the_sent_columns()
    {
        $question = ExamQuestion::factory()->create(['question' => 'Antiga?', 'score' => 5]);

        $this->patchExamQuestion($question, ['exam_id' => $question->exam_id, 'question' => 'Nova?'])
            ->assertSuccessful();

        $this->assertDatabaseHas('exam_questions', ['id' => $question->id, 'question' => 'Nova?', 'score' => 5]);
    }

    #[Test]
    public function tenant_patch_with_null_domain_returns_422_instead_of_a_server_error()
    {
        $tenant = Tenant::factory()->create();

        $response = $this->actingAs($this->authenticatedUser())
            ->patchJson("/api/tenants/{$tenant->id}", ['domain' => null], self::HEADERS);

        $response->assertStatus(422);
    }
}
