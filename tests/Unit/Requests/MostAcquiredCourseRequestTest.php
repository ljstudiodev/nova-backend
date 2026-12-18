<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\Course\MostAcquiredCourseRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class MostAcquiredCourseRequestTest extends TestCase
{
    private function rulesFor(User $user): array
    {
        $request = new MostAcquiredCourseRequest();
        $request->setUserResolver(fn () => $user);

        return $request->rules();
    }

    private function adminRules(): array
    {
        return $this->rulesFor($this->authenticatedUser(RoleNames::ADMIN->value));
    }

    public static function idFields(): array
    {
        return [
            'supervisor_id' => ['supervisor_id'],
            'entity_id' => ['entity_id'],
            'instructor_id' => ['instructor_id'],
            'created_by' => ['created_by'],
        ];
    }

    #[Test]
    #[DataProvider('idFields')]
    public function it_accepts_id_field_as_integer(string $field)
    {
        $validator = Validator::make(['time_range' => 'month', $field => 1], $this->adminRules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    #[DataProvider('idFields')]
    public function it_accepts_id_field_as_array_of_integers(string $field)
    {
        $validator = Validator::make(['time_range' => 'month', $field => [1, 2]], $this->adminRules());

        $this->assertTrue($validator->passes());
    }

    #[Test]
    #[DataProvider('idFields')]
    public function it_rejects_id_field_as_non_numeric_string(string $field)
    {
        $validator = Validator::make(['time_range' => 'month', $field => 'abc'], $this->adminRules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    #[Test]
    #[DataProvider('idFields')]
    public function it_rejects_id_field_as_array_with_invalid_member(string $field)
    {
        $validator = Validator::make(['time_range' => 'month', $field => [1, 'abc']], $this->adminRules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    #[Test]
    public function it_requires_time_range()
    {
        $validator = Validator::make([], $this->adminRules());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('time_range', $validator->errors()->toArray());
    }

    #[Test]
    public function it_prohibits_created_by_for_non_admin_roles()
    {
        $rules = $this->rulesFor($this->authenticatedUser(RoleNames::DIRECTOR->value));

        $validator = Validator::make(['time_range' => 'month', 'created_by' => 1], $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('created_by', $validator->errors()->toArray());
    }

    #[Test]
    public function it_allows_created_by_for_developer()
    {
        $rules = $this->rulesFor($this->authenticatedUser(RoleNames::DEVELOPER->value));

        $validator = Validator::make(['time_range' => 'month', 'created_by' => 1], $rules);

        $this->assertTrue($validator->passes());
    }
}
