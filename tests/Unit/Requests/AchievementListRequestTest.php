<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Achievement\AchievementListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementListRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_no_filters()
    {
        $validator = Validator::make([], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_a_valid_level()
    {
        $validator = Validator::make(['level' => 'gold'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_an_array_of_valid_levels()
    {
        $validator = Validator::make(['level' => ['gold', 'bronze']], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_level()
    {
        $validator = Validator::make(['level' => 'not-a-level'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_icon_key()
    {
        // Regressão: icon_key já validava contra AchievementLevels.
        $validator = Validator::make(['icon_key' => 'trophy'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_an_array_of_valid_icon_keys()
    {
        $validator = Validator::make(['icon_key' => ['trophy', 'medal']], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_icon_key()
    {
        $validator = Validator::make(['icon_key' => 'not-an-icon'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_background_color()
    {
        // Regressão: background_color já validava contra AchievementLevels.
        $validator = Validator::make(['background_color' => '#b91c1c'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_an_array_of_valid_background_colors()
    {
        $validator = Validator::make(
            ['background_color' => ['#b91c1c', '#15803d']],
            (new AchievementListRequest())->rules()
        );

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_background_color()
    {
        $validator = Validator::make(['background_color' => '#123456'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_created_by_as_integer()
    {
        $validator = Validator::make(['created_by' => 1], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_created_by_as_array_of_integers()
    {
        $validator = Validator::make(['created_by' => [1, 2]], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_created_by_as_non_numeric_string()
    {
        $validator = Validator::make(['created_by' => 'abc'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_order_column()
    {
        $validator = Validator::make(['orderColumn' => 'name'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_order_column_not_in_the_allow_list()
    {
        $validator = Validator::make(['orderColumn' => 'created_by'], (new AchievementListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_a_valid_created_at_range()
    {
        $validator = Validator::make(
            ['created_at' => ['2024-01-01', '2024-01-31']],
            (new AchievementListRequest())->rules()
        );

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_a_created_at_range_with_a_single_date()
    {
        $validator = Validator::make(
            ['created_at' => ['2024-01-01']],
            (new AchievementListRequest())->rules()
        );

        $this->assertTrue($validator->fails());
    }
}
