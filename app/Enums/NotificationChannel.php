<?php

namespace App\Enums;

enum NotificationChannel: string
{
    case MAIL = 'mail';
    case SMS = 'vonage';
    case DATABASE = 'database';
    case BROADCAST = 'broadcast';

    public static function toArray(): array{
        return [
            self::MAIL->value,
            self::SMS->value,
            self::DATABASE->value,
            self::BROADCAST->value
        ];
    }
}
