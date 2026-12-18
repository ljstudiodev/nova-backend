<?php

namespace App\Enums;

enum NfseStatus: string
{
    case ISSUED = 'issued';
    case PROCESSING = 'processing';
    case QUEUED = 'queued';
    case CANCELED = 'canceled';
    case ERROR = 'error';
    case DOC_READY = 'documents_ready';

    public static function toArray(): array{
        return [
            self::ISSUED->value,
            self::PROCESSING->value,
            self::QUEUED->value,
            self::CANCELED->value,
            self::ERROR->value,
            self::DOC_READY->value,
        ];
    }
}
