<?php

namespace App\Enums\Payment;

enum PaymentCardBrand: string
{
    case VISA = 'VISA';
    case MASTERCARD = 'MASTERCARD';
    case ELO = 'ELO';
    case AMEX = 'AMEX';
    case HIPERCARD = 'HIPERCARD';
}
