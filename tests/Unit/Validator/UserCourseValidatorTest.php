<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\User\UserCoursesServiceDTO;
use App\Enums\RulesToValidators\CustomRules;
use App\Models\User;
use App\Validators\User\UserCourseValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserCourseValidatorTest extends TestCase
{
    private UserCourseValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UserCourseValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all_for_get_user_courses()
    {
        $user = User::factory()->create();
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CustomRules::GET_USER_COURSES, $dto, $user->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer_for_get_user_courses()
    {
        $user = User::factory()->create();
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CustomRules::GET_USER_COURSES, $dto, $user->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero_for_get_user_courses()
    {
        $user = User::factory()->create();
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::GET_USER_COURSES, $dto, $user->id);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string_for_get_user_courses()
    {
        $user = User::factory()->create();
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::GET_USER_COURSES, $dto, $user->id);
    }

    #[Test]
    public function it_accepts_perpage_as_all_for_get_user_courses_training()
    {
        $user = User::factory()->create();
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CustomRules::GET_USER_COURSES_TRAINING, $dto, $user->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer_for_get_user_courses_training()
    {
        $user = User::factory()->create();
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CustomRules::GET_USER_COURSES_TRAINING, $dto, $user->id);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero_for_get_user_courses_training()
    {
        $user = User::factory()->create();
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::GET_USER_COURSES_TRAINING, $dto, $user->id);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string_for_get_user_courses_training()
    {
        $user = User::factory()->create();
        $dto = UserCoursesServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CustomRules::GET_USER_COURSES_TRAINING, $dto, $user->id);
    }
}
