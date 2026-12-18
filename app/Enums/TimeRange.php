<?php

namespace App\Enums;

enum TimeRange: string
{
    case DAILY = 'day';
    case WEEKLY = 'week';
    case MONTHLY = 'month';
}
