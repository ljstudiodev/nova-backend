<?php

namespace App\Enums\Payment;

/** Status da autenticação 3DS (StatusTransaction na especificação da Getnet). */
enum Payment3DSStatus: string
{
    case AUTHENTICATED = 'Authenticated';
    case DENIED = 'Denied';
    case PENDING = 'Pending';
    case PENDING_CHALLENGE = 'Pending Challenge';
    case PENDING_ENROLMENT_CONTINUE = 'Pending Enrolment Continue';

    public static function toArray(): array{
        return [
            self::AUTHENTICATED,
            self::DENIED,
            self::PENDING,
            self::PENDING_CHALLENGE,
            self::PENDING_ENROLMENT_CONTINUE
        ];
    }
}
