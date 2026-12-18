<?php

namespace Tests\Unit\Rules;

use App\Actions\Contracts\NotificationActionInterface;
use App\Models\User;
use App\Rules\IsInstanceOfRule;
use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IsInstanceOfRuleTest extends TestCase
{
    private function getErrors(string $class, mixed $value): array
    {
        $errors = [];
        (new IsInstanceOfRule($class))->validate('field', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_instance_of_concrete_class()
    {
        $user = User::factory()->make();
        $this->assertEmpty($this->getErrors(User::class, $user));
    }

    #[Test]
    public function it_passes_for_instance_implementing_interface()
    {
        $mock = Mockery::mock(NotificationActionInterface::class);
        $this->assertEmpty($this->getErrors(NotificationActionInterface::class, $mock));
    }

    #[Test]
    public function it_fails_for_wrong_class()
    {
        $user = User::factory()->make();
        $errors = $this->getErrors(NotificationActionInterface::class, $user);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('must be an instance of', $errors[0]);
    }

    #[Test]
    public function it_fails_for_string_value()
    {
        $this->assertNotEmpty($this->getErrors(User::class, User::class));
    }

    #[Test]
    public function it_fails_for_null()
    {
        $this->assertNotEmpty($this->getErrors(User::class, null));
    }
}
