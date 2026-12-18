<?php

namespace App\Enums\RulesToValidators;

enum NotificationRules : string
{
    case BROADCAST = 'BROADCAST';
    case MAIL = 'MAIL';
    case DATABASE = 'DATABASE';
    case SMS = 'SMS';
}
