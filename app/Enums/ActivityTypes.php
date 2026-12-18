<?php

namespace App\Enums;

enum ActivityTypes: string
{
    case CREATE = 'CREATE';
    case UPDATE = 'UPDATE';
    case DELETE = 'DELETE';

    public static function toArray(): array{
        return [
            self::CREATE->value,
            self::UPDATE->value,
            self::DELETE->value,
        ];
    }
}
