<?php

namespace Tests\Unit\Validator;

use App\DTO\Service\User\UserServiceDTO;
use App\Enums\RulesToValidators\CrudRules;
use App\Models\User;
use App\Validators\User\UserValidator;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class UserValidatorTest extends TestCase
{
    private UserValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->validator = new UserValidator();
    }

    public static function createTenantValues(): array
    {
        return [
            'sem tenant' => [null, true],
            'tenant existente' => ['existing', true],
            'tenant inexistente' => [999999, false],
        ];
    }

    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('createTenantValues')]
    public function it_validates_tenant_id_on_create(int|string|null $tenant, bool $valid): void
    {
        $dto = UserServiceDTO::fromArray([
            'tenant_id' => $tenant === 'existing' ? \App\Models\Tenant::factory()->create()->id : $tenant,
        ]);

        try {
            $this->validator->validate(CrudRules::CREATE, $dto);
            $errors = [];
        } catch (ValidationException $e) {
            $errors = $e->errors();
        }

        // Os demais campos obrigatorios falham de proposito; so o tenant_id interessa aqui
        $this->assertSame($valid, !array_key_exists('tenant_id', $errors));
    }

    #[Test]
    public function it_accepts_perpage_as_all()
    {
        $dto = UserServiceDTO::fromArray(['perPage' => 'all']);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_perpage_as_positive_integer()
    {
        $dto = UserServiceDTO::fromArray(['perPage' => 15]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_perpage_as_zero()
    {
        $dto = UserServiceDTO::fromArray(['perPage' => 0]);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_rejects_perpage_as_arbitrary_string()
    {
        $dto = UserServiceDTO::fromArray(['perPage' => 'everything']);

        $this->expectException(ValidationException::class);
        $this->validator->validate(CrudRules::GET, $dto);
    }

    #[Test]
    public function it_accepts_instructor_id_as_existing_user_on_get()
    {
        $instructor = User::factory()->create();
        $dto = UserServiceDTO::fromArray(['instructor_id' => $instructor->id]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_accepts_instructor_id_as_null_on_get()
    {
        $dto = UserServiceDTO::fromArray(['instructor_id' => null]);

        $this->validator->validate(CrudRules::GET, $dto);

        $this->assertTrue(true);
    }

    #[Test]
    public function it_rejects_instructor_id_not_existing_on_get()
    {
        $dto = UserServiceDTO::fromArray(['instructor_id' => 999999]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('The selected instructor id is invalid.');
        $this->validator->validate(CrudRules::GET, $dto);
    }
}
