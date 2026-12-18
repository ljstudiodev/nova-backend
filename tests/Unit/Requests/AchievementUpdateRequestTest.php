<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Achievement\AchievementUpdateRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementUpdateRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_an_empty_partial_update()
    {
        $validator = Validator::make([], (new AchievementUpdateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_a_valid_level()
    {
        $validator = Validator::make(['level' => 'silver'], (new AchievementUpdateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_level()
    {
        $validator = Validator::make(['level' => 'not-a-level'], (new AchievementUpdateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_icon_key()
    {
        $validator = Validator::make(['icon_key' => 'medal'], (new AchievementUpdateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_icon_key()
    {
        $validator = Validator::make(['icon_key' => 'not-an-icon'], (new AchievementUpdateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_background_color()
    {
        $validator = Validator::make(['background_color' => '#15803d'], (new AchievementUpdateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_background_color()
    {
        // Regressão: background_color usava a classe do enum crua (sem `new Enum(...)`).
        $validator = Validator::make(['background_color' => '#123456'], (new AchievementUpdateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_a_nonexistent_created_by()
    {
        $validator = Validator::make(['created_by' => 999999], (new AchievementUpdateRequest())->rules());

        $this->assertTrue($validator->fails());
    }
}
