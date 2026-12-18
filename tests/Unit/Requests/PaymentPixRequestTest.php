<?php

namespace Tests\Unit\Requests;

use App\Enums\RoleNames;
use App\Http\Requests\PaymentOffline\PaymentPixRequest;
use App\Models\Course;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class PaymentPixRequestTest extends TestCase
{
    #[Test]
    public function it_forces_the_logged_user_the_pix_method_and_the_course_price()
    {
        $user = $this->authenticatedUser(RoleNames::STUDENT->value);
        $course = Course::factory()->create(['price' => 8900]);

        $data = $this->validated($user, [
            'course_id' => $course->id,
            'user_id' => User::factory()->create()->id,
            'value_paid' => 1,
            'payment_method' => 'CREDIT',
        ]);

        $this->assertEquals([
            'user_id' => $user->id,
            'course_id' => $course->id,
            'payment_method' => 'INSTANT_TRANSFER',
            'value_paid' => 8900,
        ], $data);
    }

    #[Test]
    #[DataProvider('managers')]
    public function it_lets_admin_and_developer_generate_for_another_user(string $role)
    {
        $other = User::factory()->withRole(RoleNames::STUDENT->value)->create();
        $course = Course::factory()->create(['price' => 8900]);

        $data = $this->validated($this->authenticatedUser($role), ['course_id' => $course->id, 'user_id' => $other->id]);

        $this->assertSame($other->id, $data['user_id']);
    }

    public static function managers(): array
    {
        return [[RoleNames::ADMIN->value], [RoleNames::DEVELOPER->value]];
    }

    #[Test]
    public function it_requires_the_course()
    {
        $this->expectException(ValidationException::class);

        $this->validated($this->authenticatedUser(RoleNames::STUDENT->value), []);
    }

    #[Test]
    public function it_rejects_a_free_course()
    {
        $course = Course::factory()->create(['price' => 0]);

        $this->expectException(ValidationException::class);

        $this->validated($this->authenticatedUser(RoleNames::STUDENT->value), ['course_id' => $course->id]);
    }

    /** Executa o ciclo completo do FormRequest: authorize, prepareForValidation e rules. */
    private function validated(User $user, array $input): array
    {
        $this->actingAs($user);

        $request = PaymentPixRequest::create('/api/payments/pix', 'POST', $input);
        $request->setContainer(app())->setRedirector(app('redirect'));
        $request->setUserResolver(fn () => $user);
        $request->validateResolved();

        return $request->validated();
    }
}
