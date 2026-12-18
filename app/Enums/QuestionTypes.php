<?php

namespace App\Enums;

enum QuestionTypes: string
{
    case MULTIPLE_CHOICE = 'multiple_choice';
    case SIMPLE_CHOICE = 'simple_choice';

    public static function toArray(): array
    {
        return [
            self::MULTIPLE_CHOICE->value,
            self::SIMPLE_CHOICE->value,
        ];
    }
}
