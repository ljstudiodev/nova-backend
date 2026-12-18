<?php

namespace Tests\Unit\Requests;

use App\Enums\ContentVisibility;
use App\Enums\RoleNames;
use App\Http\Requests\Course\CourseShowRequest;
use App\Models\Course;
use App\Models\User;
use App\Repositories\Contracts\Course\CourseRepositoryInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CourseShowRequestTest extends TestCase
{
    private const COURSE_ID = 15;

    // ------------------------------------------------------------- authorize

    public static function authorizationCases(): array
    {
        return [
            'student, curso ativo' => [RoleNames::STUDENT->value, true, true],
            'student, curso inativo' => [RoleNames::STUDENT->value, false, false],
            'director, curso inativo' => [RoleNames::DIRECTOR->value, false, false],
            'manager, curso inativo' => [RoleNames::MANAGER->value, false, false],
            'trainer, curso inativo' => [RoleNames::TRAINER->value, false, true],
            'admin, curso inativo' => [RoleNames::ADMIN->value, false, true],
            'developer, curso inativo' => [RoleNames::DEVELOPER->value, false, true],
        ];
    }

    #[Test]
    #[DataProvider('authorizationCases')]
    public function it_authorizes_according_to_the_course_policy(string $role, bool $isActive, bool $expected): void
    {
        $user = $this->authenticatedUser($role);
        $course = new Course(['is_active' => $isActive]);

        $repository = $this->mock(CourseRepositoryInterface::class);
        $repository->shouldReceive('getCourseById')->once()->with(self::COURSE_ID)->andReturn($course);

        $this->assertSame($expected, $this->requestFor($user)->authorize($repository));
    }

    #[Test]
    public function it_does_not_authorize_a_missing_course(): void
    {
        $user = $this->authenticatedUser(RoleNames::ADMIN->value);

        $this->expectException(ModelNotFoundException::class);

        $this->requestFor($user)->authorize(app(CourseRepositoryInterface::class));
    }

    // ------------------------------------------------------------- rules

    public static function scopeFields(): array
    {
        return [
            'tenant_id' => ['tenant_id'],
            'customer_id' => ['customer_id'],
        ];
    }

    public static function validValues(): array
    {
        $values = [
            'inteiro' => 1,
            'inteiro em string' => '1',
            'array de inteiros' => [1, 2],
            'array de inteiros em string' => ['1', '2'],
            'null' => null,
        ];

        return self::forEachScopeField($values);
    }

    public static function invalidValues(): array
    {
        $values = [
            'texto' => 'abc',
            'decimal' => 1.5,
            'array com texto' => [1, 'abc'],
            'array com decimal' => [1, 1.5],
            'array com null' => [1, null],
            'array aninhado' => [[1]],
        ];

        return self::forEachScopeField($values);
    }

    #[Test]
    #[DataProvider('validValues')]
    public function it_accepts_valid_scope_values(string $field, mixed $value): void
    {
        $validator = $this->validate([$field => $value]);

        $this->assertTrue($validator->passes(), json_encode($validator->errors()->all()));
    }

    #[Test]
    #[DataProvider('invalidValues')]
    public function it_rejects_invalid_scope_values(string $field, mixed $value): void
    {
        $validator = $this->validate([$field => $value]);

        $this->assertTrue($validator->fails());
        $this->assertSame(
            ['The ' . str_replace('_', ' ', $field) . ' must be an integer or an array of integers.'],
            $validator->errors()->get($field)
        );
    }

    #[Test]
    public function all_fields_are_optional(): void
    {
        $this->assertTrue($this->validate([])->passes());
    }

    #[Test]
    public function it_accepts_every_content_visibility(): void
    {
        foreach (ContentVisibility::cases() as $visibility) {
            $this->assertTrue($this->validate(['content_visibility' => $visibility->value])->passes(), $visibility->value);
        }
    }

    #[Test]
    public function it_rejects_an_unknown_content_visibility(): void
    {
        $validator = $this->validate(['content_visibility' => 'abc']);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('content_visibility', $validator->errors()->toArray());
    }

    // ------------------------------------------------------------- prepareForValidation

    #[Test]
    public function it_overrides_the_client_scope_before_validating(): void
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create();

        $request = $this->resolve($user, $course->id, [
            'tenant_id' => 'abc',
            'customer_id' => 'abc',
            'content_visibility' => ContentVisibility::WHOLE_TENANT->value,
        ]);

        $this->assertSame([
            'tenant_id' => $user->tenant_id,
            'customer_id' => null,
            'content_visibility' => ContentVisibility::OWN_CUSTOMER->value,
        ], $request->validated());
    }

    #[Test]
    public function it_keeps_the_admin_filters_and_drops_content_visibility(): void
    {
        $user = $this->authenticatedUser(RoleNames::ADMIN->value);
        $course = Course::factory()->create();

        $request = $this->resolve($user, $course->id, [
            'tenant_id' => [1, 2],
            'content_visibility' => ContentVisibility::OWN_CUSTOMER->value,
        ]);

        $this->assertSame(['tenant_id' => [1, 2]], $request->validated());
    }

    // ------------------------------------------------------------- helpers

    private static function forEachScopeField(array $values): array
    {
        $cases = [];

        foreach (array_keys(self::scopeFields()) as $field) {
            foreach ($values as $name => $value) {
                $cases["$field: $name"] = [$field, $value];
            }
        }

        return $cases;
    }

    private function validate(array $data): \Illuminate\Validation\Validator
    {
        return Validator::make($data, (new CourseShowRequest())->rules());
    }

    private function requestFor(User $user, int $courseId = self::COURSE_ID, array $input = []): CourseShowRequest
    {
        $this->actingAs($user, 'api');

        $request = CourseShowRequest::create("/api/courses/$courseId", 'GET', $input);
        $request->setUserResolver(fn () => $user);
        $request->setContainer(app());
        $request->setRouteResolver(function () use ($request) {
            $route = new Route('GET', 'api/courses/{id}', []);
            return $route->bind($request);
        });

        return $request;
    }

    /** Ciclo completo do FormRequest: prepareForValidation, authorize e rules. */
    private function resolve(User $user, int $courseId, array $input): CourseShowRequest
    {
        $request = $this->requestFor($user, $courseId, $input);
        $request->setRedirector(app('redirect'));
        $request->validateResolved();

        return $request;
    }
}
