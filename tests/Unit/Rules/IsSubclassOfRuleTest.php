<?php

namespace Tests\Unit\Rules;

use App\Models\User;
use App\Notifications\NfseIssuedNotification;
use App\Rules\IsSubclassOfRule;
use Illuminate\Notifications\Notification;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class IsSubclassOfRuleTest extends TestCase
{
    private function getErrors(string $baseClass, mixed $value): array
    {
        $errors = [];
        (new IsSubclassOfRule($baseClass))->validate('actionClass', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_class_string_that_extends_base_class()
    {
        $this->assertEmpty($this->getErrors(Notification::class, NfseIssuedNotification::class));
    }

    #[Test]
    public function it_fails_for_class_string_that_does_not_extend_base_class()
    {
        $errors = $this->getErrors(Notification::class, User::class);
        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('must be a valid class that extends', $errors[0]);
    }

    #[Test]
    public function it_fails_when_value_is_an_object_instance_instead_of_a_string()
    {
        $notification = new NfseIssuedNotification(
            \App\DTO\Service\NotificationServiceDTO::fromArray([
                'userNotifiable' => User::factory()->make(),
                'channels' => ['mail'],
                'actionClass' => \Mockery::mock(\App\Actions\Contracts\NotificationActionInterface::class),
            ])
        );

        $this->assertNotEmpty($this->getErrors(Notification::class, $notification));
    }

    #[Test]
    public function it_fails_for_nonexistent_class_string()
    {
        $this->assertNotEmpty($this->getErrors(Notification::class, 'App\\Does\\Not\\Exist'));
    }
}
