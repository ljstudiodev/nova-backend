<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\AchievementCriteria\AchievementCriteriaUpdateRequest;
use App\Models\Achievement;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaUpdateRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_an_empty_payload()
    {
        $validator = Validator::make([], (new AchievementCriteriaUpdateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_a_partial_valid_payload()
    {
        $validator = Validator::make(
            ['target_value' => 20],
            (new AchievementCriteriaUpdateRequest())->rules()
        );

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_requires_achievement_id_to_exist_when_present()
    {
        $validator = Validator::make(
            ['achievement_id' => 999999],
            (new AchievementCriteriaUpdateRequest())->rules()
        );

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_an_existing_achievement_id()
    {
        $validator = Validator::make(
            ['achievement_id' => Achievement::factory()->create()->id],
            (new AchievementCriteriaUpdateRequest())->rules()
        );

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_metric()
    {
        $validator = Validator::make(
            ['metric' => 'not-a-metric'],
            (new AchievementCriteriaUpdateRequest())->rules()
        );

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_a_non_integer_target_value()
    {
        $validator = Validator::make(
            ['target_value' => 'abc'],
            (new AchievementCriteriaUpdateRequest())->rules()
        );

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_a_nonexistent_course_id()
    {
        $validator = Validator::make(
            ['course_id' => 999999],
            (new AchievementCriteriaUpdateRequest())->rules()
        );

        $this->assertTrue($validator->fails());
    }
}
