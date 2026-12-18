<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\User\UserWishListServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Validators\User\UserWishListValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserWishListValidatorTest extends TestCase
{
    private UserWishListValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UserWishListValidator();
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = UserWishListServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = UserWishListServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = UserWishListServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = UserWishListServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
