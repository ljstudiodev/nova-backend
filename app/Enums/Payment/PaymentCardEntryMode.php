<?php

namespace App\Enums\Payment;

enum PaymentCardEntryMode: string
{
    case CHIP = 'chip';
    case CHIP_CONTACTLESS = 'chip_contactless';
    case MANUAL = 'manual';
    case MANUAL_WITH_PASS = 'manual_with_pass';
    case MAGNETIC_STRIPE = 'magnetic_stripe';
    case MAGNETIC_STRIPE_CONTACTLESS = 'magnetic_stripe_contactless';
    case MAGNETIC_STRIPE_FALLBACK = 'magnetic_stripe_fallback';
    case CARD_ON_FILE = 'card_on_file';
    case RECURRING = 'recurring';
    case MAGNETIC_STRIPE_FULL = 'magnetic_stripe_full';
    case RECURRING_PAYMENT = 'recurring_payment';
}
