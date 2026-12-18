<?php

namespace App\Enums;

enum AchievementBackgroundColors: string
{
    case RED_700 = '#b91c1c';
    case ORANGE_700 = '#c2410c';
    case AMBER_700 = '#b45309';
    case YELLOW_700 = '#ca8a04';
    case LIME_700 = '#4d7c0f';
    case GREEN_700 = '#15803d';
    case TEAL_700 = '#0f766e';
    case CYAN_700 = '#0e7490';
    case SKY_700 = '#0369a1';
    case BLUE_700 = '#1d4ed8';
    case VIOLET_700 = '#6d28d9';
    case FUCHSIA_700 = '#a21caf';
    case PINK_700 = '#be185d';
    case ROSE_700 = '#be123c';
    case ZINC_700 = '#3f3f46';
    case WHITE = '#ffffff';

    public static function toArray(): array{
        return [
            self::RED_700->value,
            self::ORANGE_700->value,
            self::AMBER_700->value,
            self::YELLOW_700->value,
            self::LIME_700->value,
            self::GREEN_700->value,
            self::TEAL_700->value,
            self::CYAN_700->value,
            self::SKY_700->value,
            self::BLUE_700->value,
            self::VIOLET_700->value,
            self::FUCHSIA_700->value,
            self::PINK_700->value,
            self::ROSE_700->value,
            self::ZINC_700->value,
            self::WHITE->value,
        ];
    }
}
