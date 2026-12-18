<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Trail\TrailPublicListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TrailPublicListRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all', 'is_public' => true], (new TrailPublicListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15, 'is_public' => true], (new TrailPublicListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0, 'is_public' => true], (new TrailPublicListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_requires_is_public_in_the_rules()
    {
        $validator = Validator::make([], (new TrailPublicListRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('is_public', $validator->errors()->toArray());
    }

    #[Test]
    public function it_accepts_created_by_as_an_integer_or_an_array_of_integers()
    {
        foreach ([1, [1, 2]] as $value) {
            $validator = Validator::make(['created_by' => $value, 'is_public' => true], (new TrailPublicListRequest())->rules());

            $this->assertTrue($validator->passes());
        }
    }

    #[Test]
    public function it_rejects_a_non_integer_created_by()
    {
        $validator = Validator::make(['created_by' => 'abc', 'is_public' => true], (new TrailPublicListRequest())->rules());

        $this->assertTrue($validator->fails());
    }
}
