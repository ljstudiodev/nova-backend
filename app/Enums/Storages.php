<?php

namespace App\Enums;

enum Storages: string
{
    case PUBLIC = 'public';
    case LOCAL = 'local';
    case AZURE = 'azure';
}
