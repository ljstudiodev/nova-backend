<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Course\CourseServiceDTO;
use App\DTO\Service\LessonServiceDTO;
use App\DTO\Service\NodeServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Enums\TimeRange;
use App\Validators\Course\CourseValidator;
use App\Validators\LessonValidator;
use App\Validators\NodeValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * tenant_id e customer_id aceitam um inteiro ou uma lista de inteiros nas listagens de course, lesson e node
 * (e na listagem dos cursos mais adquiridos). A mesma regra, repetida em cada validator, e exercitada em todos.
 */
class IntegerOrArrayFilterRulesTest extends TestCase
{
    public static function filters(): array
    {
        $cases = [];

        // [validator, DTO, conjunto de regras, campos obrigatorios desse conjunto]
        $map = [
            'course list' => [CourseValidator::class, CourseServiceDTO::class, CrudRules::GET, []],
            'course most acquired' => [
                CourseValidator::class,
                CourseServiceDTO::class,
                CustomRules::GET_MOST_ACQUIRED_COURSES,
                ['time_range' => TimeRange::DAILY->value],
            ],
            'lesson list' => [LessonValidator::class, LessonServiceDTO::class, CrudRules::GET, []],
            'node list' => [NodeValidator::class, NodeServiceDTO::class, CrudRules::GET, []],
        ];

        foreach ($map as $name => [$validator, $dto, $method, $required]) {
            foreach (['tenant_id', 'customer_id'] as $field) {
                $cases["$name $field"] = [$validator, $dto, $method, $required, $field];
            }
        }

        return $cases;
    }

    private function validate(string $validator, string $dto, CrudRules|CustomRules $method, array $required, string $field, mixed $value): void
    {
        (new $validator())->validate($method, $dto::fromArray(array_merge($required, [$field => $value])));
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_accepts_a_single_integer(string $validator, string $dto, CrudRules|CustomRules $method, array $required, string $field): void
    {
        $this->validate($validator, $dto, $method, $required, $field, 5);

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_accepts_a_list_of_integers(string $validator, string $dto, CrudRules|CustomRules $method, array $required, string $field): void
    {
        $this->validate($validator, $dto, $method, $required, $field, [1, 2, 3]);

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_accepts_null(string $validator, string $dto, CrudRules|CustomRules $method, array $required, string $field): void
    {
        $this->validate($validator, $dto, $method, $required, $field, null);

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('filters')]
    public function it_rejects_a_list_with_a_value_that_is_not_an_integer(string $validator, string $dto, CrudRules|CustomRules $method, array $required, string $field): void
    {
        try {
            $this->validate($validator, $dto, $method, $required, $field, [1, 'x']);
            $this->fail('A lista com valor nao inteiro devia ser rejeitada.');
        } catch (ValidationException $e) {
            $this->assertSame(
                ['The ' . str_replace('_', ' ', $field) . ' must be an integer or an array of integers.'],
                $e->errors()[$field]
            );
        }
    }
}
