<?php

namespace Tests\Unit\Rules;

use App\Enums\RoleNames;
use App\Rules\RegisterRoleRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RegisterRoleRuleTest extends TestCase
{
    private function getErrors(mixed $value): array
    {
        $errors = [];
        (new RegisterRoleRule())->validate('role', $value, function ($msg) use (&$errors) {
            $errors[] = $msg;
        });
        return $errors;
    }

    #[Test]
    public function it_passes_for_student_role()
    {
        $this->assertEmpty($this->getErrors(RoleNames::STUDENT->value));
    }

    public static function nonStudentRoles(): array
    {
        return [
            'admin'     => [RoleNames::ADMIN->value],
            'developer' => [RoleNames::DEVELOPER->value],
            'trainer'   => [RoleNames::TRAINER->value],
            'director'  => [RoleNames::DIRECTOR->value],
            'manager'   => [RoleNames::MANAGER->value],
            'unknown'   => ['NotARole'],
        ];
    }

    #[Test]
    #[DataProvider('nonStudentRoles')]
    public function it_fails_for_any_non_student_role(string $role)
    {
        $errors = $this->getErrors($role);

        $this->assertNotEmpty($errors);
        $this->assertContains('Role name must be student.', $errors);
    }
}
