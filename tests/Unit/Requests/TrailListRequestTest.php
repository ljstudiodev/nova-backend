<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Trail\TrailListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrailListRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new TrailListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new TrailListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_when_omitted()
    {
        $validator = Validator::make([], (new TrailListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new TrailListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $validator = Validator::make(['perPage' => -5], (new TrailListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $validator = Validator::make(['perPage' => 'everything'], (new TrailListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_prohibits_is_public_on_the_private_list()
    {
        foreach ([true, false, 1, 0] as $value) {
            $validator = Validator::make(['is_public' => $value], (new TrailListRequest())->rules());

            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey('is_public', $validator->errors()->toArray());
        }
    }
}
