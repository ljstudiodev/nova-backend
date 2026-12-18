<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Course\CourseServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\Training;
use App\Models\User;
use App\Validators\Course\CourseValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseValidatorTest extends TestCase
{
    private CourseValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CourseValidator();
    }

    public static function mostAcquiredIdFields(): array
    {
        return [
            'supervisor_id' => ['supervisor_id'],
            'entity_id' => ['entity_id'],
            'created_by' => ['created_by'],
            'instructor_id' => ['instructor_id'],
        ];
    }

    #[Test]
    #[DataProvider('mostAcquiredIdFields')]
    public function most_acquired_accepts_id_field_as_integer(string $field)
    {
        $dto = CourseServiceDTO::fromArray(['time_range' => 'month', $field => 1]);

        $this->validator->validate(CustomRules::GET_MOST_ACQUIRED_COURSES, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('mostAcquiredIdFields')]
    public function most_acquired_accepts_id_field_as_array_of_integers(string $field)
    {
        $dto = CourseServiceDTO::fromArray(['time_range' => 'month', $field => [1, 2]]);

        $this->validator->validate(CustomRules::GET_MOST_ACQUIRED_COURSES, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    #[DataProvider('mostAcquiredIdFields')]
    public function most_acquired_rejects_id_field_as_array_with_invalid_member(string $field)
    {
        $dto = CourseServiceDTO::fromArray(['time_range' => 'month', $field => [1, 'abc']]);

        $this->expectException(ValidationException::class);

        $this->validator->validate(CustomRules::GET_MOST_ACQUIRED_COURSES, $dto);
    }

    #[Test]
    public function most_acquired_requires_time_range()
    {
        $dto = CourseServiceDTO::fromArray([]);

        $this->expectException(ValidationException::class);

        $this->validator->validate(CustomRules::GET_MOST_ACQUIRED_COURSES, $dto);
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = CourseServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = CourseServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = CourseServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = CourseServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    private function createData(array $overrides = []): CourseServiceDTO
    {
        return CourseServiceDTO::fromArray($overrides + [
            'name' => 'Curso ' . uniqid(),
            'training_id' => Training::factory()->create()->id,
            'created_by' => User::factory()->create()->id,
            'instructor_id' => User::factory()->create()->id,
            'supervisor_id' => User::factory()->create()->id,
            'price' => 100,
            'workload' => 40,
        ]);
    }

    #[Test]
    public function create_accepts_an_integer_workload()
    {
        $this->validator->validate(CrudRules::CREATE, $this->createData(['workload' => 40]));

        $this->assertTrue(true);
    }

    #[Test]
    public function create_accepts_a_zero_workload()
    {
        $this->validator->validate(CrudRules::CREATE, $this->createData(['workload' => 0]));

        $this->assertTrue(true);
    }

    #[Test]
    public function create_requires_workload()
    {
        $this->expectException(ValidationException::class);

        $this->validator->validate(CrudRules::CREATE, $this->createData(['workload' => null]));
    }

    #[Test]
    public function update_accepts_a_boolean_or_omitted_remove_thumbnail()
    {
        $this->validator->validate(CrudRules::UPDATE, CourseServiceDTO::fromArray(['remove_thumbnail' => true]), 1);
        $this->validator->validate(CrudRules::UPDATE, CourseServiceDTO::fromArray(['remove_thumbnail' => false]), 1);
        $this->validator->validate(CrudRules::UPDATE, CourseServiceDTO::fromArray(['workload' => 3]), 1);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function update_rule_rejects_a_non_boolean_remove_thumbnail()
    {
        // O DTO tipado como bool impede montar o caso inválido; testamos a regra diretamente.
        $property = new \ReflectionProperty($this->validator, 'rules');
        $rule = $property->getValue($this->validator)[CrudRules::UPDATE->value]['remove_thumbnail'];

        foreach (['yes', ['x'], 5] as $value) {
            $this->assertTrue(
                \Illuminate\Support\Facades\Validator::make(['remove_thumbnail' => $value], ['remove_thumbnail' => $rule])->fails()
            );
        }
    }

    #[Test]
    public function update_accepts_a_boolean_or_omitted_remove_video_intro()
    {
        $this->validator->validate(CrudRules::UPDATE, CourseServiceDTO::fromArray(['remove_video_intro' => true]), 1);
        $this->validator->validate(CrudRules::UPDATE, CourseServiceDTO::fromArray(['remove_video_intro' => false]), 1);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function update_rule_rejects_a_non_boolean_remove_video_intro()
    {
        $property = new \ReflectionProperty($this->validator, 'rules');
        $rule = $property->getValue($this->validator)[CrudRules::UPDATE->value]['remove_video_intro'];

        foreach (['yes', ['x'], 5] as $value) {
            $this->assertTrue(
                \Illuminate\Support\Facades\Validator::make(['remove_video_intro' => $value], ['remove_video_intro' => $rule])->fails()
            );
        }
    }
}
