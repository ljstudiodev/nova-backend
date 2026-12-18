<?php

namespace Resource;

use App\Enums\RoleNames;
use App\Http\Resources\ExamQuestionResource;
use App\Http\Resources\Nested\ExamQuestionNestedResource;
use App\Models\ExamQuestion;
use App\Models\User;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExamQuestionResourcesTest extends TestCase
{
    private function render(string $resource, ExamQuestion $question, ?User $viewer): array
    {
        $request = $this->app->make('request');
        $request->setUserResolver(fn () => $viewer);

        return (new $resource($question))->toResponse($request)->getData(true)['data'];
    }

    public static function resources(): array
    {
        return [
            'nested' => [ExamQuestionNestedResource::class],
            'full'   => [ExamQuestionResource::class],
        ];
    }

    public static function privilegedRoles(): array
    {
        $roles = [RoleNames::DEVELOPER, RoleNames::ADMIN, RoleNames::TRAINER];
        $cases = [];

        foreach (self::resources() as $name => [$resource]) {
            foreach ($roles as $role) {
                $cases["$name - {$role->value}"] = [$resource, $role->value];
            }
        }

        return $cases;
    }

    #[Test]
    #[DataProvider('privilegedRoles')]
    public function it_returns_the_correct_answer_for_roles_that_manage_exams(string $resource, string $role): void
    {
        $question = ExamQuestion::factory()->create();

        $data = $this->render($resource, $question, $this->authenticatedUser($role));

        $this->assertArrayHasKey('correct_answer', $data);
        $this->assertEquals($question->correct_answer, $data['correct_answer']);
    }

    #[Test]
    #[DataProvider('resources')]
    public function it_omits_the_correct_answer_for_student(string $resource): void
    {
        $question = ExamQuestion::factory()->create();

        $data = $this->render($resource, $question, $this->authenticatedUser(RoleNames::STUDENT->value));

        $this->assertArrayNotHasKey('correct_answer', $data);
    }

    #[Test]
    #[DataProvider('resources')]
    public function it_omits_the_correct_answer_without_an_authenticated_user(string $resource): void
    {
        $data = $this->render($resource, ExamQuestion::factory()->create(), null);

        $this->assertArrayNotHasKey('correct_answer', $data);
    }

    #[Test]
    #[DataProvider('resources')]
    public function it_keeps_the_other_fields_for_student(string $resource): void
    {
        $question = ExamQuestion::factory()->create();

        $data = $this->render($resource, $question, $this->authenticatedUser(RoleNames::STUDENT->value));

        $this->assertSame($question->id, $data['id']);
        $this->assertSame($question->question, $data['question']);
        $this->assertSame($question->question_type->value, $data['question_type']);
        $this->assertSame(json_encode($question->options), $data['options']);
        $this->assertEquals($question->score, $data['score']);
        $this->assertArrayHasKey('created_at', $data);
        $this->assertArrayHasKey('updated_at', $data);
    }
}
