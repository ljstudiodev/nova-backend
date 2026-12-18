<?php

namespace App\Enums;

enum SubscriptionReasons: string
{
    case COURSE_ENROLLMENT = 'course_enrollment';
    case INSTANCE_ADMIN = 'instance_admin';
    case ADMIN_GLOBAL = 'admin_global';
    case USER_FOLLOW = 'user_follow';

    public static function toArray(): array{
        return [
            self::COURSE_ENROLLMENT->value,
            self::INSTANCE_ADMIN->value,
            self::ADMIN_GLOBAL->value,
            self::USER_FOLLOW->value,
        ];
    }
}
