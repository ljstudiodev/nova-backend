<?php

namespace App\Enums\Payment;

enum PaymentServiceCodeRangeOfServices: string
{
    case NO_RESTRICTIONS = 'no_restrictions';
    case GOODS_SERVICES = 'goods_services';
    case ATM = 'atm';
    case CASH = 'cash';
}
