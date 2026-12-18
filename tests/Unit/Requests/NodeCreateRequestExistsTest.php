<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\Node\NodeCreateRequest;
use App\Models\Course;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class NodeCreateRequestExistsTest extends TestCase
{
    private function validator(User $user, int $courseId)
    {
        $data = ['name' => 'Node', 'course_id' => $courseId];

        $request = NodeCreateRequest::create('/api/node', 'POST', $data);
        $request->setUserResolver(fn () => $user);

        return Validator::make($data, $request->rules());
    }

    private function userWithRole(RoleNames $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role->value);

        return $user;
    }

    #[Test]
    public function it_rejects_a_soft_deleted_course_for_a_user_that_cannot_delete_it()
    {
        $course = Course::factory()->create();
        $course->delete();

        $validator = $this->validator($this->userWithRole(RoleNames::TRAINER), $course->id);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('course_id', $validator->errors()->toArray());
    }

    #[Test]
    public function it_accepts_a_soft_deleted_course_for_a_user_that_can_delete_it()
    {
        $course = Course::factory()->create();
        $course->delete();

        $validator = $this->validator($this->userWithRole(RoleNames::ADMIN), $course->id);

        $this->assertTrue($validator->passes());
    }

    #[Test]
    public function it_accepts_an_active_course_for_any_user()
    {
        $course = Course::factory()->create();

        $this->assertTrue($this->validator($this->userWithRole(RoleNames::TRAINER), $course->id)->passes());
        $this->assertTrue($this->validator($this->userWithRole(RoleNames::ADMIN), $course->id)->passes());
    }
}
