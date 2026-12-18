<?php

namespace App\Enums\Payment;

enum PaymentTokenizationType: string
{
    case UCAF = 'UCAF';
    case TAVV = 'TAVV';
}
