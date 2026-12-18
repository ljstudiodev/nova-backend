<?php

namespace App\Enums\Payment;

enum PaymentMethod: string
{
    case CREDIT = 'CREDIT';
    case DEBIT = 'DEBIT';
    case CREDIT_AUTHORIZATION = 'CREDIT_AUTHORIZATION';
    case CREDIT_PRE_AUTHORIZATION = 'CREDIT_PRE_AUTHORIZATION';
    case INSTANT_TRANSFER = 'INSTANT_TRANSFER';
    case INSTANT_TRANSFER_PREAUTH = 'INSTANT_TRANSFER_PREAUTH';
    case BOLETO = 'BOLETO';
    case FREE = 'FREE';

    public static function toArray(): array{
        return [
            self::CREDIT->value,
            self::DEBIT->value,
            self::CREDIT_AUTHORIZATION->value,
            self::CREDIT_PRE_AUTHORIZATION->value,
            self::INSTANT_TRANSFER->value,
            self::INSTANT_TRANSFER_PREAUTH->value,
            self::BOLETO->value,
            self::FREE->value
        ];
    }
}
