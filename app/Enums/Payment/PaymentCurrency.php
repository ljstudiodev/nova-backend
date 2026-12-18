<?php

namespace App\Enums\Payment;

enum PaymentCurrency: string
{
    case BRL = 'BRL';
    case ARS = 'ARS';
    case CLP = 'CLP';
    case USD = 'USD';
    case UYU = 'UYU';
    case EUR = 'EUR';
    case MXN = 'MXN';
}
