<?php

namespace Resource;

use App\Enums\RoleNames;
use App\Http\Resources\Nested\UserNestedResource;
use App\Models\Course;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserNestedResourceTest extends TestCase
{
    private const PERSONAL_KEYS = ['email', 'user_doc', 'phone', 'voucher'];

    private const HEADERS = [
        'Accept' => 'application/json',
        'Authorization' => 'Bearer fake_jwt',
    ];

    private function resolve(User $target, ?User $viewer): array
    {
        $request = Request::create('/');
        $request->setUserResolver(fn () => $viewer);

        return (new UserNestedResource($target))->resolve($request);
    }

    #[Test]
    public function it_returns_personal_data_when_the_viewer_can_view_contact()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $target = User::factory()->withRole(RoleNames::STUDENT->value)->create();

        $data = $this->resolve($target, $admin);

        $this->assertSame($target->email, $data['email']);
        $this->assertSame($target->user_doc, $data['user_doc']);
        $this->assertSame($target->phone, $data['phone']);
        $this->assertSame($target->voucher, $data['voucher']);
    }

    #[Test]
    public function it_always_exposes_email_verified_at()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $verified = User::factory()->create(['email_verified_at' => now()]);
        $unverified = User::factory()->create(['email_verified_at' => null]);

        $this->assertArrayHasKey('email_verified_at', $this->resolve($verified, $student));
        $this->assertNotNull($this->resolve($verified, $student)['email_verified_at']);
        $this->assertNull($this->resolve($unverified, $student)['email_verified_at']);
    }

    #[Test]
    public function it_omits_personal_data_when_the_viewer_cannot_view_contact()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);

        $data = $this->resolve(User::factory()->create(), $student);

        foreach (self::PERSONAL_KEYS as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
        $this->assertSame(['id', 'name', 'email_verified_at', 'created_at', 'updated_at'], array_keys($data));
    }

    #[Test]
    public function it_omits_personal_data_without_an_authenticated_user()
    {
        $data = $this->resolve(User::factory()->create(), null);

        foreach (self::PERSONAL_KEYS as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
    }

    #[Test]
    public function it_keeps_the_formatting()
    {
        $user = User::factory()->create();

        $data = $this->resolve($user, null);

        $this->assertSame($user->id, $data['id']);
        $this->assertSame($user->name, $data['name']);
        $this->assertSame($user->created_at->format('d/m/Y H:i:s'), $data['created_at']);
        $this->assertSame($user->updated_at->format('d/m/Y H:i:s'), $data['updated_at']);
    }

    #[Test]
    public function a_student_reading_a_course_does_not_receive_the_instructor_personal_data()
    {
        $student = $this->authenticatedUser(RoleNames::STUDENT->value);
        $instructor = User::factory()->create(['tenant_id' => $student->tenant_id]);
        $course = Course::factory()->create(['instructor_id' => $instructor->id, 'is_active' => true]);

        $response = $this->actingAs($student)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertSuccessful();
        $this->assertSame($instructor->id, $response->json('data.instructor.id'));
        foreach (self::PERSONAL_KEYS as $key) {
            $this->assertArrayNotHasKey($key, $response->json('data.instructor'));
        }
    }

    #[Test]
    public function an_admin_reading_a_course_receives_the_instructor_personal_data()
    {
        $admin = $this->authenticatedUser(RoleNames::ADMIN->value);
        $instructor = User::factory()->withRole(RoleNames::TRAINER->value)->create();
        $course = Course::factory()->create(['instructor_id' => $instructor->id, 'is_active' => true]);

        $response = $this->actingAs($admin)->getJson("/api/courses/{$course->id}", self::HEADERS);

        $response->assertSuccessful();
        $this->assertSame($instructor->email, $response->json('data.instructor.email'));
        $this->assertSame($instructor->user_doc, $response->json('data.instructor.user_doc'));
    }
}
