<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\DashboardServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\DashboardValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class DashboardValidatorTest extends TestCase
{
    private DashboardValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new DashboardValidator();
    }

    #[Test]
    public function it_accepts_empty_filters()
    {
        $dto = DashboardServiceDTO::fromArray([]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_tenant_id_as_integer()
    {
        $dto = DashboardServiceDTO::fromArray(['tenant_id' => 1]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_tenant_id_as_array_of_integers()
    {
        $dto = DashboardServiceDTO::fromArray(['tenant_id' => [1, 2, 3]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_tenant_id_as_array_with_invalid_member()
    {
        $dto = DashboardServiceDTO::fromArray(['tenant_id' => [1, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_customer_id_as_integer()
    {
        $dto = DashboardServiceDTO::fromArray(['customer_id' => 5]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_customer_id_as_array_of_integers()
    {
        $dto = DashboardServiceDTO::fromArray(['customer_id' => [5, 6]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_customer_id_as_array_with_invalid_member()
    {
        $dto = DashboardServiceDTO::fromArray(['customer_id' => [5, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_course_id_as_integer()
    {
        $dto = DashboardServiceDTO::fromArray(['course_id' => 10]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_course_id_as_array_of_integers()
    {
        $dto = DashboardServiceDTO::fromArray(['course_id' => [10, 20]]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_course_id_as_empty_array()
    {
        $dto = DashboardServiceDTO::fromArray(['course_id' => []]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_course_id_as_array_with_invalid_member()
    {
        $dto = DashboardServiceDTO::fromArray(['course_id' => [10, 'abc']]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_time_range_as_day()
    {
        $dto = DashboardServiceDTO::fromArray(['time_range' => 'day']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_time_range_as_week()
    {
        $dto = DashboardServiceDTO::fromArray(['time_range' => 'week']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_time_range_as_month()
    {
        $dto = DashboardServiceDTO::fromArray(['time_range' => 'month']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_time_range_as_null()
    {
        $dto = DashboardServiceDTO::fromArray(['time_range' => null]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_time_range_as_invalid_value()
    {
        $dto = DashboardServiceDTO::fromArray(['time_range' => 'year']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = DashboardServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = DashboardServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = DashboardServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_negative_integer()
    {
        $dto = DashboardServiceDTO::fromArray(['perPage' => -5]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = DashboardServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
