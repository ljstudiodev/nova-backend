<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\Course\CoursesByUserPreferencesServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\User;
use App\Validators\Course\CoursesByUserPreferenceValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CoursesByUserPreferenceValidatorTest extends TestCase
{
    private CoursesByUserPreferenceValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new CoursesByUserPreferenceValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $user = User::factory()->create();

        $dto = CoursesByUserPreferencesServiceDTO::fromArray([
            'user_id' => $user->id,
            'perPage' => 'all',
        ]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $user = User::factory()->create();

        $dto = CoursesByUserPreferencesServiceDTO::fromArray([
            'user_id' => $user->id,
            'perPage' => 15,
        ]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $user = User::factory()->create();

        $dto = CoursesByUserPreferencesServiceDTO::fromArray([
            'user_id' => $user->id,
            'perPage' => 0,
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $user = User::factory()->create();

        $dto = CoursesByUserPreferencesServiceDTO::fromArray([
            'user_id' => $user->id,
            'perPage' => 'everything',
        ]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
