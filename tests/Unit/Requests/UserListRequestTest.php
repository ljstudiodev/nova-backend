<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\User\UserListRequest;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserListRequestTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->authenticatedUser());
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $validator = Validator::make(['perPage' => 'all'], (new UserListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $validator = Validator::make(['perPage' => 15], (new UserListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_perpage_when_omitted()
    {
        $validator = Validator::make([], (new UserListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $validator = Validator::make(['perPage' => 0], (new UserListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $validator = Validator::make(['perPage' => -5], (new UserListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $validator = Validator::make(['perPage' => 'everything'], (new UserListRequest())->rules());

        $this->assertTrue($validator->fails());
    }

    #[Test]
    public function it_prohibits_instructor_id_for_non_trainer()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::DIRECTOR->value));

        $validator = Validator::make(['instructor_id' => 1], (new UserListRequest())->rules());

        $this->assertTrue($validator->fails());
        $this->assertEquals('The instructor id field is prohibited.', $validator->errors()->first('instructor_id'));
    }

    #[Test]
    public function it_accepts_instructor_id_for_trainer()
    {
        $trainer = $this->authenticatedUser(RoleNames::TRAINER->value);
        $this->actingAs($trainer);

        $validator = Validator::make(['instructor_id' => $trainer->id], (new UserListRequest())->rules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_rejects_instructor_id_not_existing_for_trainer()
    {
        $this->actingAs($this->authenticatedUser(RoleNames::TRAINER->value));

        $validator = Validator::make(['instructor_id' => 999999], (new UserListRequest())->rules());

        $this->assertTrue($validator->fails());
    }
}
