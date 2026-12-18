<?php

namespace App\Enums\Payment;

enum PaymentServiceCodeAuthorizationProcess: string
{
    case NORMAL_RULES = 'normal_rules';
    case BY_ISSUER_ONLINE = 'by_issuer_online';
}
