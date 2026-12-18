<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\Course\CourseCreateRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use ReflectionMethod;
use Tests\TestCase;

class CourseCreateRequestWorkloadTest extends TestCase
{
    private function request(array $data): CourseCreateRequest
    {
        $user = User::factory()->create();
        $user->assignRole(RoleNames::ADMIN->value);
        $this->actingAs($user, 'api');

        $request = CourseCreateRequest::create('/api/course', 'POST', $data);
        $request->setUserResolver(fn () => $user);

        (new ReflectionMethod($request, 'prepareForValidation'))->invoke($request);

        return $request;
    }

    private function workloadValidator(array $data)
    {
        $request = $this->request($data);

        return Validator::make($request->all(), ['workload' => $request->rules()['workload']]);
    }

    public static function emptyWorkloads(): array
    {
        return [
            'null' => [['workload' => null]],
            'empty string' => [['workload' => '']],
            'zero' => [['workload' => 0]],
            'missing' => [[]],
        ];
    }

    #[Test]
    #[DataProvider('emptyWorkloads')]
    public function it_defaults_an_empty_workload_to_zero(array $data)
    {
        $this->assertSame(0, $this->request($data)->input('workload'));
    }

    #[Test]
    #[DataProvider('emptyWorkloads')]
    public function an_empty_workload_passes_validation_after_the_default(array $data)
    {
        $this->assertTrue($this->workloadValidator($data)->passes());
    }

    #[Test]
    public function it_keeps_an_informed_workload()
    {
        $request = $this->request(['workload' => 40]);

        $this->assertSame(40, $request->input('workload'));
        $this->assertTrue($this->workloadValidator(['workload' => 40])->passes());
    }

    #[Test]
    public function it_rejects_a_non_integer_workload()
    {
        $validator = $this->workloadValidator(['workload' => 'abc']);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('workload', $validator->errors()->toArray());
    }

    #[Test]
    public function it_rejects_a_negative_workload()
    {
        $this->assertTrue($this->workloadValidator(['workload' => -5])->fails());
    }

    #[Test]
    public function workload_is_required_by_the_rules()
    {
        $rules = (new CourseCreateRequest())->setUserResolver(fn () => null)->rules();

        $this->assertStringContainsString('required', $rules['workload']);
        $this->assertStringContainsString('integer', $rules['workload']);
    }
}
