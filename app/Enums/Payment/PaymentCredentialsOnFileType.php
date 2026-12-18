<?php

namespace App\Enums\Payment;

enum PaymentCredentialsOnFileType: string
{
    case ONE_CLICK = 'ONE_CLICK';
    case ONE_CLICK_PAYMENT = 'ONE_CLICK_PAYMENT';
    case RECURRING = 'RECURRING';
    case RECURRING_PAYMENT = 'RECURRING_PAYMENT';
}
