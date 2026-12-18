<?php

namespace App\Enums\Payment;

enum PaymentServiceCodeInterchange: string
{
    case INTERNATIONAL = 'international';
    case NATIONAL_ONLY = 'national_only';
    case NOT_AVAILABLE = 'not_available';
}
