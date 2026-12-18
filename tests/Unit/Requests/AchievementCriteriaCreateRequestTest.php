<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\AchievementCriteria\AchievementCriteriaCreateRequest;
use App\Models\Achievement;
use App\Models\Course;
use App\Models\Exam;
use App\Models\Trail;
use App\Models\Training;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCriteriaCreateRequestTest extends TestCase
{
    private function validPayload(): array
    {
        return [
            'achievement_id' => Achievement::factory()->create()->id,
            'metric' => 'courses_completed',
            'target_value' => 10,
        ];
    }

    #[Test]
    public function it_accepts_a_valid_payload()
    {
        $validator = Validator::make($this->validPayload(), (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_requires_achievement_id()
    {
        $data = $this->validPayload();
        unset($data['achievement_id']);

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_achievement_id_to_exist()
    {
        $data = $this->validPayload();
        $data['achievement_id'] = 999999;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_metric()
    {
        $data = $this->validPayload();
        unset($data['metric']);

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_an_invalid_metric()
    {
        $data = $this->validPayload();
        $data['metric'] = 'not-a-metric';

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_target_value()
    {
        $data = $this->validPayload();
        unset($data['target_value']);

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_a_non_integer_target_value()
    {
        $data = $this->validPayload();
        $data['target_value'] = 'abc';

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_course_id()
    {
        $data = $this->validPayload();
        $data['course_id'] = Course::factory()->create()->id;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_a_nonexistent_course_id()
    {
        $data = $this->validPayload();
        $data['course_id'] = 999999;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_trail_id()
    {
        $data = $this->validPayload();
        $data['trail_id'] = Trail::factory()->create()->id;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_a_nonexistent_trail_id()
    {
        $data = $this->validPayload();
        $data['trail_id'] = 999999;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_training_id()
    {
        $data = $this->validPayload();
        $data['training_id'] = Training::factory()->create()->id;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_a_nonexistent_training_id()
    {
        $data = $this->validPayload();
        $data['training_id'] = 999999;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_exam_id()
    {
        $data = $this->validPayload();
        $data['exam_id'] = Exam::factory()->create()->id;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_a_nonexistent_exam_id()
    {
        $data = $this->validPayload();
        $data['exam_id'] = 999999;

        $validator = Validator::make($data, (new AchievementCriteriaCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }
}
