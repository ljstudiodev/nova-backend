<?php

namespace App\Enums\Payment;

enum PaymentServiceCodePinRequired: string
{
    case REQUIRED = 'required';
    case NOT_REQUIRED = 'not_required';
    case WHEN_FEASIBLE = 'when_feasible';
}
