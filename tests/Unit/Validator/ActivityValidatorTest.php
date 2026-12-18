<?php

namespace Tests\Unit\Validator;

use App\Models\Payment;
use App\DTO\Service\ActivityServiceDTO;
use App\Enums\ActivityTypes;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\ExamAttempt;
use App\Models\UserProgress;
use App\Validators\ActivityValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ActivityValidatorTest extends TestCase
{
    private ActivityValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new ActivityValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = ActivityServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = ActivityServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = ActivityServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = ActivityServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_customer_id_on_create()
    {
        $dto = ActivityServiceDTO::fromArray($this->validCreateData() + [
            'customer_id' => 1,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The customer id field is prohibited.');
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_tenant_id_on_create()
    {
        $dto = ActivityServiceDTO::fromArray($this->validCreateData() + [
            'tenant_id' => 1,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The tenant id field is prohibited.');
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_instructor_id_on_create()
    {
        $dto = ActivityServiceDTO::fromArray($this->validCreateData() + [
            'instructor_id' => 1,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The instructor id field is prohibited.');
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_user_id_on_create()
    {
        $dto = ActivityServiceDTO::fromArray($this->validCreateData() + [
            'user_id' => 1,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user id field is prohibited.');
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_accepts_user_id_as_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['user_id' => 1]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_user_id_as_array_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['user_id' => [1, 2, 3]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_user_id_as_non_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['user_id' => ['abc']]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The user id must be an integer or an array of integers.');
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_customer_id_as_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['customer_id' => 1]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_customer_id_as_array_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['customer_id' => [1, 2, 3]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_customer_id_as_non_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['customer_id' => ['abc']]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The customer id must be an integer or an array of integers.');
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_tenant_id_as_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['tenant_id' => 1]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_tenant_id_as_array_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['tenant_id' => [1, 2, 3]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_tenant_id_as_non_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['tenant_id' => ['abc']]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The tenant id must be an integer or an array of integers.');
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_instructor_id_as_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['instructor_id' => 1]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_instructor_id_as_array_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['instructor_id' => [1, 2, 3]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_instructor_id_as_non_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['instructor_id' => ['abc']]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The instructor id must be an integer or an array of integers.');
        $this->validator->validate(CrudRules::GET, $dto);
    }

    private function validCreateData(): array
    {
        return [
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
        ];
    }

    #[Test]
    public function it_accepts_payment_id_as_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['payment_id' => 1]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_payment_id_as_array_of_integers_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['payment_id' => [1, 2, 3]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_payment_id_as_array_with_non_integer_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['payment_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The payment id must be an integer or an array of integers.');
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_payment_id_as_order_column_on_get()
    {
        $dto = ActivityServiceDTO::fromArray(['orderColumn' => 'payment_id']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_each_new_activity_type_on_create()
    {
        foreach (ActivityTypes::cases() as $type) {
            $dto = ActivityServiceDTO::fromArray([
                'activity_type' => $type->value,
                'exam_attempt_id' => ExamAttempt::factory()->create()->id,
                'user_progress_id' => UserProgress::factory()->create()->id,
            ]);

            $this->validator->validate(CrudRules::CREATE, $dto);
        }

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_legacy_activity_type_on_create()
    {
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => 'TRANSACTION',
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
            'user_progress_id' => UserProgress::factory()->create()->id,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected activity type is invalid.');
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_accepts_create_with_only_exam_attempt_id()
    {
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'exam_attempt_id' => ExamAttempt::factory()->create()->id,
        ]);

        $this->validator->validate(CrudRules::CREATE, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_create_with_only_user_progress_id()
    {
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'user_progress_id' => UserProgress::factory()->create()->id,
        ]);

        $this->validator->validate(CrudRules::CREATE, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_create_with_only_payment_id()
    {
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'payment_id' => Payment::factory()->create()->id,
        ]);

        $this->validator->validate(CrudRules::CREATE, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_create_when_payment_id_does_not_exist()
    {
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'payment_id' => 999999,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected payment id is invalid.');
        $this->validator->validate(CrudRules::CREATE, $dto);
    }

    #[Test]
    public function it_rejects_create_without_any_target_id()
    {
        $dto = ActivityServiceDTO::fromArray([
            'activity_type' => ActivityTypes::CREATE->value,
            'ip_address' => '127.0.0.1',
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::CREATE, $dto);
    }
}
