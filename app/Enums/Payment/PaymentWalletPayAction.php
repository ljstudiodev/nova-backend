<?php

namespace App\Enums\Payment;

enum PaymentWalletPayAction: string
{
    case FT = 'FT';
    case FP = 'FP';
    case PP = 'PP';
    case BP = 'BP';
}
