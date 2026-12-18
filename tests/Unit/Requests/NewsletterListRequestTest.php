<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Newsletter\NewsletterListRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NewsletterListRequestTest extends TestCase
{
    private function validatorFor(array $data)
    {
        return Validator::make(
            array_merge(['subscriber_id' => User::factory()->create()->id], $data),
            (new NewsletterListRequest())->rules()
        );
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $this->assertTrue($this->validatorFor(['perPage' => 'all'])->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $this->assertTrue($this->validatorFor(['perPage' => 15])->passes());
    }

    #[Test]
    public function it_accepts_perpage_when_omitted()
    {
        $this->assertTrue($this->validatorFor([])->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $this->assertTrue($this->validatorFor(['perPage' => 0])->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $this->assertTrue($this->validatorFor(['perPage' => -5])->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $this->assertTrue($this->validatorFor(['perPage' => 'everything'])->fails());
    }

    #[Test]
    public function it_requires_subscriber_id()
    {
        $validator = Validator::make([], (new NewsletterListRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('subscriber_id', $validator->errors()->toArray());
    }

    #[Test]
    public function it_rejects_unknown_subscriber_id()
    {
        $validator = Validator::make(['subscriber_id' => 999999], (new NewsletterListRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('subscriber_id', $validator->errors()->toArray());
    }
}
