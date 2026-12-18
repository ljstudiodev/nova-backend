<?php

namespace Tests\Unit\Rules;

use App\Enums\RoleNames;
use App\Rules\RoleScaleRule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ranking (menor numero = mais poder):
 * Developer(1) > Admin(2) > Director(3) > Manager(4) > Trainer(5) > Student(6)
 *
 * - Developer atribui qualquer role
 * - Admin atribui qualquer role exceto Developer (pode atribuir a propria)
 * - Demais so atribuem roles estritamente abaixo da sua
 */
class RoleScaleRuleTest extends TestCase
{
    private const MESSAGE = 'User cannot set this role';

    private function errors(string $actorRole, string $requestedRole): array
    {
        $errors = [];
        (new RoleScaleRule($this->authenticatedUser($actorRole)))->validate(
            'role',
            $requestedRole,
            function ($message) use (&$errors) {
                $errors[] = $message;
            }
        );

        return $errors;
    }

    #[Test]
    #[DataProvider('roleMatrix')]
    public function it_validates_the_role_scale(string $actorRole, string $requestedRole, bool $allowed): void
    {
        $errors = $this->errors($actorRole, $requestedRole);

        if ($allowed) {
            $this->assertEmpty($errors, "$actorRole should be able to set $requestedRole");
        } else {
            $this->assertSame([self::MESSAGE], $errors, "$actorRole should NOT be able to set $requestedRole");
        }
    }

    public static function roleMatrix(): array
    {
        $roles = RoleNames::toArray();
        $rank = RoleNames::toArrayIdsWithNamesIndexed();
        $matrix = [];

        foreach ($roles as $actor) {
            foreach ($roles as $requested) {
                $allowed = match ($actor) {
                    RoleNames::DEVELOPER->value => true,
                    RoleNames::ADMIN->value => $rank[$requested] >= $rank[$actor],
                    default => $rank[$requested] > $rank[$actor],
                };
                $matrix["$actor sets $requested"] = [$actor, $requested, $allowed];
            }
        }

        return $matrix;
    }

    #[Test]
    public function developer_can_set_any_role(): void
    {
        foreach (RoleNames::toArray() as $requested) {
            $this->assertEmpty($this->errors(RoleNames::DEVELOPER->value, $requested));
        }
    }

    #[Test]
    public function admin_cannot_set_developer_but_can_set_admin(): void
    {
        $this->assertSame([self::MESSAGE], $this->errors(RoleNames::ADMIN->value, RoleNames::DEVELOPER->value));
        $this->assertEmpty($this->errors(RoleNames::ADMIN->value, RoleNames::ADMIN->value));
    }

    #[Test]
    public function director_cannot_set_his_own_role_or_higher(): void
    {
        foreach ([RoleNames::DEVELOPER, RoleNames::ADMIN, RoleNames::DIRECTOR] as $requested) {
            $this->assertSame([self::MESSAGE], $this->errors(RoleNames::DIRECTOR->value, $requested->value));
        }
    }

    #[Test]
    public function student_cannot_set_any_role(): void
    {
        foreach (RoleNames::toArray() as $requested) {
            $this->assertSame([self::MESSAGE], $this->errors(RoleNames::STUDENT->value, $requested));
        }
    }

    private function errorsForTarget(string $actorRole, string $requestedRole, bool $self): array
    {
        $actor = $this->authenticatedUser($actorRole);
        $targetId = $self ? $actor->id : $actor->id + 1000;

        $errors = [];
        (new RoleScaleRule($actor, $targetId))->validate('role', $requestedRole, function ($message) use (&$errors) {
            $errors[] = $message;
        });

        return $errors;
    }

    #[Test]
    #[DataProvider('actorRoles')]
    public function sending_his_own_role_on_his_own_profile_is_allowed(string $actorRole): void
    {
        $this->assertEmpty($this->errorsForTarget($actorRole, $actorRole, true));
    }

    #[Test]
    #[DataProvider('actorRoles')]
    public function sending_his_own_role_for_another_user_follows_the_scale(string $actorRole): void
    {
        $errors = $this->errorsForTarget($actorRole, $actorRole, false);

        if (in_array($actorRole, [RoleNames::DEVELOPER->value, RoleNames::ADMIN->value], true)) {
            $this->assertEmpty($errors);
        } else {
            $this->assertSame([self::MESSAGE], $errors);
        }
    }

    #[Test]
    public function raising_his_own_role_on_his_own_profile_is_still_denied(): void
    {
        $this->assertSame([self::MESSAGE], $this->errorsForTarget(RoleNames::DIRECTOR->value, RoleNames::ADMIN->value, true));
        $this->assertSame([self::MESSAGE], $this->errorsForTarget(RoleNames::STUDENT->value, RoleNames::TRAINER->value, true));
    }

    #[Test]
    public function lowering_his_own_role_on_his_own_profile_follows_the_scale(): void
    {
        $this->assertEmpty($this->errorsForTarget(RoleNames::DIRECTOR->value, RoleNames::STUDENT->value, true));
    }

    public static function actorRoles(): array
    {
        return array_map(fn ($role) => [$role], array_combine(RoleNames::toArray(), RoleNames::toArray()));
    }

    #[Test]
    public function it_reports_a_single_error_per_attempt(): void
    {
        $this->assertCount(1, $this->errors(RoleNames::MANAGER->value, RoleNames::ADMIN->value));
    }
}
