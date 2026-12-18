<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\PaymentQuery\PaymentListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentListRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new PaymentListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new PaymentListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_when_omitted()
    {
        $validator = Validator::make([], (new PaymentListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new PaymentListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $validator = Validator::make(['perPage' => -5], (new PaymentListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $validator = Validator::make(['perPage' => 'everything'], (new PaymentListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    #[DataProvider('valuePaidCases')]
    public function it_validates_value_paid_filter(mixed $value, bool $passes)
    {
        $validator = Validator::make(["value_paid" => $value], (new PaymentListRequest())->rules());

        $this->assertSame($passes, $validator->passes());
    }

    public static function valuePaidCases(): array
    {
        return [
            "integer" => [100, true],
            "range" => [[100, 500], true],
            "bad string" => ["abc", false],
            "bad range" => [[100, "x"], false],
        ];
    }
}
