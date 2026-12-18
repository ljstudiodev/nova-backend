<?php

namespace App\Enums\Payment;

enum PaymentApiRequest: string
{
    case GENERATE_PAYMENT = 'generate_payment';
    case CHECK_PAYMENT = 'check_payment';
}
