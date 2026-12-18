<?php

namespace Tests\Unit\Requests;

use App\Http\Requests\Lesson\LessonListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class LessonListRequestTest extends TestCase
{
    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new LessonListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new LessonListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_when_omitted()
    {
        $validator = Validator::make([], (new LessonListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new LessonListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $validator = Validator::make(['perPage' => -5], (new LessonListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $validator = Validator::make(['perPage' => 'everything'], (new LessonListRequest())->rules());

        $this->assertTrue($validator->fails());
    }
}
