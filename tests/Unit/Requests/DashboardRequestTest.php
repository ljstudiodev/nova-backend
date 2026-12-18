<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Dashboard\DashboardRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_no_filters()
    {
        $validator = Validator::make([], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_tenant_id_as_integer()
    {
        $validator = Validator::make(['tenant_id' => 1], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_tenant_id_as_array_of_integers()
    {
        $validator = Validator::make(['tenant_id' => [1, 2]], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_tenant_id_as_non_numeric_string()
    {
        $validator = Validator::make(['tenant_id' => 'abc'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_customer_id_as_integer()
    {
        $validator = Validator::make(['customer_id' => 1], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_customer_id_as_array_of_integers()
    {
        $validator = Validator::make(['customer_id' => [1, 2]], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_customer_id_as_array_with_invalid_member()
    {
        $validator = Validator::make(['customer_id' => [1, 'abc']], (new DashboardRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_course_id_as_integer()
    {
        $validator = Validator::make(['course_id' => 1], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_course_id_as_array_of_integers()
    {
        $validator = Validator::make(['course_id' => [1, 2, 3]], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_course_id_as_empty_array()
    {
        // Este é o caso de um Trainer sem nenhum curso próprio (instructor_id sem match).
        $validator = Validator::make(['course_id' => []], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_course_id_as_non_numeric_string()
    {
        $validator = Validator::make(['course_id' => 'abc'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_time_range_as_day()
    {
        $validator = Validator::make(['time_range' => 'day'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_time_range_as_week()
    {
        $validator = Validator::make(['time_range' => 'week'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_time_range_as_month()
    {
        $validator = Validator::make(['time_range' => 'month'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_missing_time_range()
    {
        $validator = Validator::make([], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_time_range_as_invalid_value()
    {
        $validator = Validator::make(['time_range' => 'year'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new DashboardRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new DashboardRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $validator = Validator::make(['perPage' => -5], (new DashboardRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $validator = Validator::make(['perPage' => 'everything'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_granularity_values()
    {
        foreach (['day', 'week', 'month'] as $value) {
            $validator = Validator::make(['granularity' => $value], (new DashboardRequest())->rules());

            $this->assertTrue($validator->passes(), $value);
        }
    }

    #[Test]
    public function it_accepts_missing_or_null_granularity()
    {
        $this->assertTrue(Validator::make([], (new DashboardRequest())->rules())->passes());
        $this->assertTrue(Validator::make(['granularity' => null], (new DashboardRequest())->rules())->passes());
    }

    #[Test]
    public function it_rejects_invalid_granularity()
    {
        $validator = Validator::make(['granularity' => 'year'], (new DashboardRequest())->rules());

        $this->assertTrue($validator->fails());
    }
}
