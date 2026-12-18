<?php

namespace App\Enums;

enum DeviceTypes: string
{
    case MOBILE = 'mobile';
    case DESKTOP = 'desktop';
    case TABLET = 'tablet';
    case ROBOT = 'robot';
    case SYSTEM = 'system';

    public static function toArray(): array{
        return [
            self::MOBILE->value,
            self::DESKTOP->value,
            self::TABLET->value,
            self::ROBOT->value,
            self::SYSTEM->value
        ];
    }
}
