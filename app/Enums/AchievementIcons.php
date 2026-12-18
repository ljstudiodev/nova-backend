<?php

namespace App\Enums;

enum AchievementIcons: string
{
    case MEDAL = 'medal';
    case TROPHY = 'trophy';
    case CROWN = 'crown';
    case STAR = 'star';
    case FIRE = 'fire';
    case LIGHTNING = 'lightning';
    case GRADUATION_CAP = 'graduation_cap';
    case BOOK_OPEN = 'book_open';
    case ROCKET = 'rocket';
    case TARGET = 'target';
    case DIAMOND = 'diamond';
    case SHIELD_STAR = 'shield_star';
    case COMPASS = 'compass';
    case FLAG = 'flag';
    case SPARKLE = 'sparkle';
    case LIGHTBULB = 'lightbulb';
    case SEAL = 'seal';
    case CERTIFICATE = 'certificate';
    case PUZZLE_PIECE = 'puzzle_piece';
    case HEART = 'heart';
    case MOUNTAINS = 'mountains';
    case FEATHER = 'feather';
    case SUN = 'sun';
    case CHECK_CIRCLE = 'check_circle';

    public static function toArray(): array{
        return [
            self::MEDAL->value,
            self::TROPHY->value,
            self::CROWN->value,
            self::STAR->value,
            self::FIRE->value,
            self::LIGHTNING->value,
            self::GRADUATION_CAP->value,
            self::BOOK_OPEN->value,
            self::ROCKET->value,
            self::TARGET->value,
            self::DIAMOND->value,
            self::SHIELD_STAR->value,
            self::COMPASS->value,
            self::FLAG->value,
            self::SPARKLE->value,
            self::LIGHTBULB->value,
            self::SEAL->value,
            self::CERTIFICATE->value,
            self::PUZZLE_PIECE->value,
            self::HEART->value,
            self::MOUNTAINS->value,
            self::FEATHER->value,
            self::SUN->value,
            self::CHECK_CIRCLE->value,
        ];
    }
}
