<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\AchievementCriteria\AchievementCriteriaListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaListRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_no_filters()
    {
        $validator = Validator::make([], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_achievement_id_as_integer()
    {
        $validator = Validator::make(['achievement_id' => 1], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_achievement_id_as_array_of_integers()
    {
        $validator = Validator::make(['achievement_id' => [1, 2]], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_achievement_id_as_array_with_invalid_member()
    {
        $validator = Validator::make(['achievement_id' => [1, 'abc']], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_metric()
    {
        $validator = Validator::make(['metric' => 'courses_completed'], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_an_array_of_valid_metrics()
    {
        $validator = Validator::make(
            ['metric' => ['courses_completed', 'exams_passed']],
            (new AchievementCriteriaListRequest())->rules()
        );

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_metric()
    {
        $validator = Validator::make(['metric' => 'not-a-metric'], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_course_id_trail_id_training_id_and_exam_id_as_integers()
    {
        $validator = Validator::make([
            'course_id' => 1,
            'trail_id' => 2,
            'training_id' => 3,
            'exam_id' => 4,
        ], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_course_id_trail_id_training_id_and_exam_id_as_arrays_of_integers()
    {
        $validator = Validator::make([
            'course_id' => [1, 2],
            'trail_id' => [3, 4],
            'training_id' => [5, 6],
            'exam_id' => [7, 8],
        ], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_course_id_as_array_with_invalid_member()
    {
        $validator = Validator::make(['course_id' => [1, 'abc']], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_trail_id_as_array_with_invalid_member()
    {
        $validator = Validator::make(['trail_id' => [1, 'abc']], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_training_id_as_array_with_invalid_member()
    {
        $validator = Validator::make(['training_id' => [1, 'abc']], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_exam_id_as_array_with_invalid_member()
    {
        $validator = Validator::make(['exam_id' => [1, 'abc']], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_target_value_on_list()
    {
        $validator = Validator::make(['target_value' => 10], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_order_column()
    {
        $validator = Validator::make(['orderColumn' => 'target_value'], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_order_column_not_in_the_allow_list()
    {
        $validator = Validator::make(['orderColumn' => 'not-a-column'], (new AchievementCriteriaListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_created_at_range()
    {
        $validator = Validator::make(
            ['created_at' => ['2024-01-01', '2024-01-31']],
            (new AchievementCriteriaListRequest())->rules()
        );

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_a_created_at_range_with_a_single_date()
    {
        $validator = Validator::make(
            ['created_at' => ['2024-01-01']],
            (new AchievementCriteriaListRequest())->rules()
        );

        $this->assertTrue($validator->fails());
    }
}
