<?php

namespace App\Enums\Payment;

enum PaymentBillingAddressType: string
{
    case RESIDENCIAL = 'RESIDENCIAL';
    case INSTALACAO = 'INSTALACAO';
    case CORRESPONDENCIA = 'CORRESPONDENCIA';
    case FISCAL = 'FISCAL';
    case COBRANCA = 'COBRANCA';
}
