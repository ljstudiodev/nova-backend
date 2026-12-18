<?php

namespace App\Enums\RulesToValidators;

enum NfseActionValidators: string
{
    case QUEUE = 'queue';
    case CHECK = 'check';
    case DOC = 'doc';
}
