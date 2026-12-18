<?php

namespace App\Enums;

enum RoleNames: string
{
    case DEVELOPER = 'Developer';
    case ADMIN = 'Admin';
    case DIRECTOR = 'Director';
    case MANAGER = 'Manager';
    case TRAINER = 'Trainer';
    case STUDENT = 'Student';

    public static function toArray(): array
    {
        return [
            self::DEVELOPER->value,
            self::ADMIN->value,
            self::DIRECTOR->value,
            self::MANAGER->value,
            self::TRAINER->value,
            self::STUDENT->value
        ];
    }

    public static function toArrayIdsWithNamesIndexed(): array{
        return [
            self::DEVELOPER->value => 1,
            self::ADMIN->value => 2,
            self::DIRECTOR->value => 3,
            self::MANAGER->value => 4,
            self::TRAINER->value => 5,
            self::STUDENT->value => 6
        ];
    }
}
