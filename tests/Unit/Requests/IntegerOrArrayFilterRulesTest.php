<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Course\CourseListRequest;
use App\Http\Requests\Lesson\LessonListRequest;
use App\Http\Requests\Lesson\LessonShowRequest;
use App\Http\Requests\Node\NodeListRequest;
use App\Http\Requests\Node\NodeShowRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Os filtros tenant_id, customer_id (e course_id na listagem de nodes) aceitam um inteiro ou uma lista de inteiros.
 * Mesma regra, repetida em cinco FormRequests: aqui ela e exercitada em todos.
 */
class IntegerOrArrayFilterRulesTest extends TestCase
{
    public static function filters(): array
    {
        $map = [
            CourseListRequest::class => ['tenant_id', 'customer_id'],
            LessonListRequest::class => ['tenant_id', 'customer_id'],
            LessonShowRequest::class => ['tenant_id', 'customer_id'],
            NodeListRequest::class => ['course_id', 'tenant_id', 'customer_id'],
            NodeShowRequest::class => ['tenant_id', 'customer_id'],
        ];

        $cases = [];
        foreach ($map as $request => $fields) {
            foreach ($fields as $field) {
                $cases[class_basename($request) . ' ' . $field] = [$request, $field];
            }
        }

        return $cases;
    }

    private function validate(string $request, string $field, mixed $value): \Illuminate\Validation\Validator
    {
        return Validator::make([$field => $value], [$field => (new $request())->rules()[$field]]);
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_accepts_a_single_integer(string $request, string $field): void
    {
        $this->assertTrue($this->validate($request, $field, 5)->passes());
        $this->assertTrue($this->validate($request, $field, '5')->passes());
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_accepts_a_list_of_integers(string $request, string $field): void
    {
        $this->assertTrue($this->validate($request, $field, [1, 2, 3])->passes());
        $this->assertTrue($this->validate($request, $field, ['1', '2'])->passes());
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_accepts_null(string $request, string $field): void
    {
        $this->assertTrue($this->validate($request, $field, null)->passes());
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_rejects_a_value_that_is_not_an_integer(string $request, string $field): void
    {
        $validator = $this->validate($request, $field, 'abc');

        $this->assertTrue($validator->fails());
        $this->assertSame(
            ["The " . str_replace('_', ' ', $field) . " must be an integer or an array of integers."],
            $validator->errors()->get($field)
        );
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_rejects_a_list_with_a_value_that_is_not_an_integer(string $request, string $field): void
    {
        $this->assertTrue($this->validate($request, $field, [1, 'x'])->fails());
    }
}
