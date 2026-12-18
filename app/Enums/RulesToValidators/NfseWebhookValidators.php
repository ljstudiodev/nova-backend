<?php

namespace App\Enums\RulesToValidators;

enum NfseWebhookValidators: string
{
    case ISSUED = 'issued';
    case CANCELED = 'canceled';
    case ERROR = 'error';
    case DOC_READY = 'documents_ready';
}
