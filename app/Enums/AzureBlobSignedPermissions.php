<?php

namespace App\Enums;

enum AzureBlobSignedPermissions :string
{
    case CREATION = 'c';
    case DELETION = 'd';
    case WRITE = 'w';
    case READ = 'r';
}
