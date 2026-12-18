<?php

namespace App\Enums\Payment;

enum PaymentConsumerType: string
{
    case INDIVIDUAL = 'INDIVIDUAL';
    case COMPANY = 'COMPANY';
}
