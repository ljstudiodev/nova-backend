<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Achievement\AchievementCreateRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementCreateRequestTest extends TestCase
{
    private function validPayload(): array
    {
        return [
            'name' => 'First Achievement',
            'created_by' => User::factory()->create()->id,
            'level' => 'gold',
            'icon_key' => 'trophy',
            'background_color' => '#b91c1c',
            'is_active' => true,
        ];
    }

    #[Test]
    public function it_accepts_a_valid_payload()
    {
        $validator = Validator::make($this->validPayload(), (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_requires_name()
    {
        $data = $this->validPayload();
        unset($data['name']);

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_level()
    {
        $data = $this->validPayload();
        unset($data['level']);

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_an_invalid_level()
    {
        $data = $this->validPayload();
        $data['level'] = 'not-a-level';

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_icon_key()
    {
        $data = $this->validPayload();
        unset($data['icon_key']);

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_an_invalid_icon_key()
    {
        $data = $this->validPayload();
        $data['icon_key'] = 'not-an-icon';

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_background_color()
    {
        $data = $this->validPayload();
        unset($data['background_color']);

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_white_as_background_color()
    {
        $data = $this->validPayload();
        $data['background_color'] = '#ffffff';

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_an_invalid_background_color()
    {
        // Regressão: background_color usava a classe do enum crua (sem `new Enum(...)`),
        // o que quebrava a validação em vez de simplesmente rejeitar o valor.
        $data = $this->validPayload();
        $data['background_color'] = '#123456';

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_is_active()
    {
        $data = $this->validPayload();
        unset($data['is_active']);

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_created_by_to_exist()
    {
        $data = $this->validPayload();
        $data['created_by'] = 999999;

        $validator = Validator::make($data, (new AchievementCreateRequest())->rules());

        $this->assertTrue($validator->fails());
    }
}
