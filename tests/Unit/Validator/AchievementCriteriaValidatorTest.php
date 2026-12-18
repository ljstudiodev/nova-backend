<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Achievement\AchievementCriteriaServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\Achievement;
use App\Models\AchievementCriteria;
use App\Models\Course;
use App\Models\Trail;
use App\Validators\Achievement\AchievementCriteriaValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaValidatorTest extends TestCase
{
    private AchievementCriteriaValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new AchievementCriteriaValidator();
    }

    // ---- GET -----------------------------------------------------------

    #[Test]
    public function it_accepts_empty_filters_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_achievement_id_as_integer_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['achievement_id' => 1]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_achievement_id_as_array_of_integers_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['achievement_id' => [1, 2]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_achievement_id_as_array_with_invalid_member_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['achievement_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_a_valid_metric_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['metric' => 'courses_completed']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_an_invalid_metric_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['metric' => 'not-a-metric']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_array_shaped_filters_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => [1, 2],
            'metric' => ['courses_completed', 'exams_passed'],
            'course_id' => [3, 4],
            'trail_id' => [5, 6],
            'training_id' => [7, 8],
            'exam_id' => [9, 10],
        ]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_course_id_trail_id_training_id_and_exam_id_as_integers_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([
            'course_id' => 1,
            'trail_id' => 2,
            'training_id' => 3,
            'exam_id' => 4,
        ]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_course_id_as_array_with_invalid_member_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['course_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_trail_id_as_array_with_invalid_member_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['trail_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_training_id_as_array_with_invalid_member_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['training_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_exam_id_as_array_with_invalid_member_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['exam_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_target_value_on_get()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['target_value' => 10]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_an_invalid_order_column()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray(['orderColumn' => 'not-a-column']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    // ---- CREATE ----------------------------------------------------------

    #[Test]
    public function it_accepts_a_valid_payload_on_create()
    {
        $achievement = Achievement::factory()->create();

        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $this->validator->validate(CrudRules::CREATE, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_create_without_required_fields()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_with_nonexistent_achievement_id()
    {
        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => 999999,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_with_invalid_metric()
    {
        $achievement = Achievement::factory()->create();

        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'not-a-metric',
            'target_value' => 10,
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_with_duplicate_achievement_id_metric_target_value_combination()
    {
        $achievement = Achievement::factory()->create();
        AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_accepts_create_with_only_course_id_filled()
    {
        $achievement = Achievement::factory()->create();
        $course = Course::factory()->create();

        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 1,
            'course_id' => $course->id,
        ]);

        $this->validator->validate(CrudRules::CREATE, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_create_with_course_id_and_trail_id_both_filled()
    {
        $achievement = Achievement::factory()->create();
        $course = Course::factory()->create();
        $trail = Trail::factory()->create();

        $dto = AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
            'course_id' => $course->id,
            'trail_id' => $trail->id,
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    // ---- UPDATE ------------------------------------------------------------

    #[Test]
    public function it_accepts_a_partial_valid_payload_on_update()
    {
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create(['achievement_id' => $achievement->id]);

        $dto = AchievementCriteriaServiceDTO::fromArray(['target_value' => 99]);

        $this->validator->validate(CrudRules::UPDATE, $dto, $criteria->id, $criteria);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_allows_keeping_the_same_values_on_update()
    {
        $achievement = Achievement::factory()->create();
        $criteria = AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $dto = AchievementCriteriaServiceDTO::fromArray(['target_value' => 10]);

        $this->validator->validate(CrudRules::UPDATE, $dto, $criteria->id, $criteria);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_updating_to_a_combination_already_used_by_another_criteria()
    {
        $achievement = Achievement::factory()->create();
        AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);
        $criteria = AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'metric' => 'exams_passed',
            'target_value' => 20,
        ]);

        $dto = AchievementCriteriaServiceDTO::fromArray([
            'metric' => 'courses_completed',
            'target_value' => 10,
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::UPDATE, $dto, $criteria->id, $criteria);
    }

    #[Test]
    public function it_falls_back_to_the_current_record_when_checking_mutual_exclusivity_on_partial_update()
    {
        // Regressão: se o Validator usar $dto->course_id cru em vez do fallback
        // para o registro atual, um update parcial que só envia trail_id
        // não vai perceber que course_id já está preenchido no registro existente.
        $achievement = Achievement::factory()->create();
        $course = Course::factory()->create();
        $trail = Trail::factory()->create();
        $criteria = AchievementCriteria::factory()->create([
            'achievement_id' => $achievement->id,
            'course_id' => $course->id,
        ]);

        $dto = AchievementCriteriaServiceDTO::fromArray(['trail_id' => $trail->id]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::UPDATE, $dto, $criteria->id, $criteria);
    }

    #[Test]
    public function it_rejects_update_with_invalid_metric()
    {
        $criteria = AchievementCriteria::factory()->create();

        $dto = AchievementCriteriaServiceDTO::fromArray(['metric' => 'not-a-metric']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::UPDATE, $dto, $criteria->id, $criteria);
    }

    // ---- criterio por item -------------------------------------------------

    private function createErrors(array $payload): array
    {
        try {
            $this->validator->validate(CrudRules::CREATE, AchievementCriteriaServiceDTO::fromArray(
                array_merge(['achievement_id' => Achievement::factory()->create()->id], $payload)
            ));
        } catch (ValidationException $e) {
            return array_keys($e->errors());
        }

        return [];
    }

    private function item(string $column): int
    {
        $model = [
            'course_id' => Course::class,
            'trail_id' => Trail::class,
            'training_id' => \App\Models\Training::class,
            'exam_id' => \App\Models\Exam::class,
        ][$column];

        return $model::factory()->create()->id;
    }

    public static function itemMetrics(): array
    {
        return [
            'curso' => ['course_id', 'courses_completed'],
            'trilha' => ['trail_id', 'trails_completed'],
            'treinamento' => ['training_id', 'trainings_completed'],
            'prova' => ['exam_id', 'exams_passed'],
        ];
    }

    #[Test]
    #[DataProvider('itemMetrics')]
    public function it_accepts_an_item_with_its_metric_and_target_one(string $column, string $metric)
    {
        $this->assertSame([], $this->createErrors(['metric' => $metric, 'target_value' => 1, $column => $this->item($column)]));
    }

    #[Test]
    #[DataProvider('itemMetrics')]
    public function it_rejects_an_item_with_a_target_other_than_one(string $column, string $metric)
    {
        foreach ([0, 2] as $target) {
            $this->assertSame(['target_value'], $this->createErrors(['metric' => $metric, 'target_value' => $target, $column => $this->item($column)]));
        }
    }

    #[Test]
    #[DataProvider('itemMetrics')]
    public function it_rejects_an_item_with_a_metric_that_does_not_use_it(string $column, string $metric)
    {
        $id = $this->item($column);
        $others = array_diff(\App\Enums\AchievementMetrics::toArray(), [$metric]);

        foreach ($others as $other) {
            $this->assertSame([$column], $this->createErrors(['metric' => $other, 'target_value' => 1, $column => $id]), $other);
        }
    }

    #[Test]
    public function it_rejects_a_partial_update_that_adds_an_item_to_a_criterion_with_a_higher_target()
    {
        $criteria = AchievementCriteria::factory()->create(['target_value' => 10]);
        $dto = AchievementCriteriaServiceDTO::fromArray(['course_id' => $this->item('course_id')]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::UPDATE, $dto, $criteria->id, $criteria);
    }

    #[Test]
    public function it_rejects_a_partial_update_that_raises_the_target_of_an_item_criterion()
    {
        $criteria = AchievementCriteria::factory()->create(['target_value' => 1, 'course_id' => $this->item('course_id')]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::UPDATE, AchievementCriteriaServiceDTO::fromArray(['target_value' => 5]), $criteria->id, $criteria);
    }

    #[Test]
    public function it_explains_the_duplicated_combination()
    {
        $achievement = Achievement::factory()->create();
        AchievementCriteria::factory()->create(['achievement_id' => $achievement->id, 'target_value' => 1, 'course_id' => $this->item('course_id')]);

        $this->expectExceptionMessage('use another achievement');
        $this->validator->validate(CrudRules::CREATE, AchievementCriteriaServiceDTO::fromArray([
            'achievement_id' => $achievement->id,
            'metric' => 'courses_completed',
            'target_value' => 1,
            'course_id' => $this->item('course_id'),
        ]));
    }
}
