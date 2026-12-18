<?php

namespace App\Enums\Payment;

enum PaymentTransactionType: string
{
    case FULL = 'FULL';
    case INSTALL_NO_INTEREST = 'INSTALL_NO_INTEREST';
    case INSTALL_WITH_INTEREST = 'INSTALL_WITH_INTEREST';
}
