<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Course\CourseServiceDTO;
use App\DTO\Service\LessonServiceDTO;
use App\DTO\Service\NodeServiceDTO;
use App\Enums\ContentVisibility;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\Course\CourseValidator;
use App\Validators\LessonValidator;
use App\Validators\NodeValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Formato do escopo de visualizacao nas regras de GET de Course, Node e Lesson.
 */
class ContentVisibilityRulesTest extends TestCase
{
    private const VALIDATORS = [
        'course' => [CourseValidator::class, CourseServiceDTO::class],
        'node' => [NodeValidator::class, NodeServiceDTO::class],
        'lesson' => [LessonValidator::class, LessonServiceDTO::class],
    ];

    public static function validScopes(): array
    {
        return self::cases([
            'no scope' => [[]],
            'admin filter without visibility' => [['tenant_id' => [1, 2], 'customer_id' => 3]],
            'viewer with customer' => [['tenant_id' => 1, 'customer_id' => 2, 'content_visibility' => ContentVisibility::OWN_CUSTOMER->value]],
            'viewer without customer' => [['tenant_id' => 1, 'customer_id' => null, 'content_visibility' => ContentVisibility::WHOLE_TENANT->value]],
        ]);
    }

    public static function invalidScopes(): array
    {
        return self::cases([
            'unknown visibility' => [['tenant_id' => 1, 'content_visibility' => 'everything'], 'content_visibility'],
            'visibility without tenant' => [['content_visibility' => ContentVisibility::OWN_CUSTOMER->value], 'tenant_id'],
            'visibility with empty tenant list' => [['tenant_id' => [], 'content_visibility' => ContentVisibility::WHOLE_TENANT->value], 'tenant_id'],
        ]);
    }

    #[Test]
    #[DataProvider('validScopes')]
    public function it_accepts_a_well_formed_scope(string $entity, array $data): void
    {
        $this->validate($entity, $data);

        $this->addToAssertionCount(1);
    }

    #[Test]
    #[DataProvider('invalidScopes')]
    public function it_rejects_a_malformed_scope(string $entity, array $data, string $field): void
    {
        try {
            $this->validate($entity, $data);
            $this->fail('A validacao deveria falhar.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey($field, $exception->errors());
        }
    }

    private function validate(string $entity, array $data): void
    {
        [$validator, $dto] = self::VALIDATORS[$entity];

        (new $validator())->validate(CrudRules::GET, $dto::fromArray($data));
    }

    private static function cases(array $scenarios): array
    {
        $cases = [];
        foreach (array_keys(self::VALIDATORS) as $entity) {
            foreach ($scenarios as $name => $arguments) {
                $cases["$entity, $name"] = [$entity, ...$arguments];
            }
        }

        return $cases;
    }
}
