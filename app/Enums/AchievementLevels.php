<?php

namespace App\Enums;

enum AchievementLevels: string
{
    case BRONZE = 'bronze';
    case SILVER = 'silver';
    case GOLD = 'gold';
    case PLATINUM = 'platinum';

    public static function toArray(): array{
        return [
            self::BRONZE->value,
            self::SILVER->value,
            self::GOLD->value,
            self::PLATINUM->value,
        ];
    }
}
