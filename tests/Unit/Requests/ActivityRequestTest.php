<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Activity\ActivityRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActivityRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new ActivityRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new ActivityRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_when_omitted()
    {
        $validator = Validator::make([], (new ActivityRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new ActivityRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $validator = Validator::make(['perPage' => -5], (new ActivityRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $validator = Validator::make(['perPage' => 'everything'], (new ActivityRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    public static function integerOrArrayFields(): array
    {
        return [
            'customer_id' => ['customer_id'],
            'tenant_id' => ['tenant_id'],
            'instructor_id' => ['instructor_id'],
            'user_id' => ['user_id'],
            'exam_attempt_id' => ['exam_attempt_id'],
            'user_progress_id' => ['user_progress_id'],
            'payment_id' => ['payment_id'],
        ];
    }

    #[Test]
    #[DataProvider('integerOrArrayFields')]
    public function it_accepts_field_as_integer(string $field)
    {
        $validator = Validator::make([$field => 1], (new ActivityRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    #[DataProvider('integerOrArrayFields')]
    public function it_accepts_field_as_array_of_integers(string $field)
    {
        $validator = Validator::make([$field => [1, 2, 3]], (new ActivityRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    #[DataProvider('integerOrArrayFields')]
    public function it_accepts_field_when_omitted(string $field)
    {
        $validator = Validator::make([], (new ActivityRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    #[DataProvider('integerOrArrayFields')]
    public function it_rejects_field_as_non_integer_string(string $field)
    {
        $validator = Validator::make([$field => 'abc'], (new ActivityRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertEquals(
            'The '.str_replace('_', ' ', $field).' must be an integer or an array of integers.',
            $validator->errors()->first($field)
        );
    }

    #[Test]
    #[DataProvider('integerOrArrayFields')]
    public function it_rejects_field_as_array_with_non_integer_value(string $field)
    {
        $validator = Validator::make([$field => [1, 'abc']], (new ActivityRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_accepts_payment_id_as_order_column()
    {
        $validator = Validator::make(['orderColumn' => 'payment_id'], (new ActivityRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_new_activity_types_as_filter()
    {
        foreach (['CREATE', 'UPDATE', 'DELETE'] as $type) {
            $validator = Validator::make(['activity_type' => $type], (new ActivityRequest())->rules());

            $this->assertTrue($validator->passes(), $type);
        }
    }

    #[Test]
    public function it_rejects_legacy_activity_types_as_filter()
    {
        foreach (['TRANSACTION', 'LESSON_WATCH', 'NODE_EXAM', 'COURSE_EXAM'] as $type) {
            $validator = Validator::make(['activity_type' => $type], (new ActivityRequest())->rules());

            $this->assertTrue($validator->fails(), $type);
        }
    }
}
