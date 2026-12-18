<?php

namespace App\Enums\RulesToValidators;

enum CrudRules: string
{
    case GET = 'get';
    case GET_ONE = 'get_one';
    case CREATE = 'create';
    case UPDATE = 'update';
}
