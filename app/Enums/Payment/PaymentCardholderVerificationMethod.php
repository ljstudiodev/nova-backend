<?php

namespace App\Enums\Payment;

enum PaymentCardholderVerificationMethod: string
{
    case OFFLINE_PIN = 'offline_pin';
    case ONLINE_PIN = 'online_pin';
    case SIGNATURE = 'signature';
    case NO_CVM = 'no_cvm';
    case FAIL_CVM_PROCESSING = 'fail_cvm_processing';
}
