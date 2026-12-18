<?php

namespace App\Enums\Payment;

enum PaymentStatus: string
{
    case AUTHORIZED = 'AUTHORIZED';
    case APPROVED = 'APPROVED';
    case CAPTURED = 'CAPTURED';
    case DENIED = 'DENIED';
    case ERROR = 'ERROR';
    case CANCELED = 'CANCELED';
    case REFUNDED = 'REFUNDED';
    case PENDING = 'PENDING';
    case REGISTERED = 'REGISTERED';
    case PAID = 'PAID';
    public static function toArray() : array{
        return [
            self::AUTHORIZED->value,
            self::APPROVED->value,
            self::CAPTURED->value,
            self::DENIED->value,
            self::ERROR->value,
            self::CANCELED->value,
            self::REFUNDED->value,
            self::PENDING->value,
            self::REGISTERED->value,
            self::PAID->value,
        ];
    }

    public static function statusAuthCapture(): array {
        return [
            self::AUTHORIZED->value,
            self::APPROVED->value,
            self::CAPTURED->value,
            self::DENIED->value,
            self::ERROR->value,
        ];
    }

    public static function statusCapture(): array {
        return [
            self::CAPTURED->value,
            self::DENIED->value,
            self::ERROR->value,
        ];
    }

    public static function statusCancel(): array {
        return [
            self::CANCELED->value,
            self::REFUNDED->value,
            self::DENIED->value,
            self::ERROR->value,
        ];
    }

    public static function statusPix(): array{
        return [
            self::PENDING->value,
            self::APPROVED->value,
            self::DENIED->value,
            self::ERROR->value
        ];
    }

    public static function statusBoleto(): array{
        return [
            self::REGISTERED->value,
            self::CANCELED->value,
            self::PAID->value,
            self::ERROR->value
        ];
    }
}
