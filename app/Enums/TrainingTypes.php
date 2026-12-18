<?php

namespace App\Enums;

enum TrainingTypes: string
{
    case COMMERCIAL = 'commercial';
    case TECHNICAL = 'technical';
    case OPERATIONS = 'operations';
    case FINANCIAL = 'financial';
    case MARKETING = 'marketing';
    case COMMUNICATION = 'communication';

    public static function toArray() : array{
        return [
            self::COMMERCIAL->value,
            self::TECHNICAL->value,
            self::OPERATIONS->value,
            self::FINANCIAL->value,
            self::MARKETING->value,
            self::COMMUNICATION->value,
        ];
    }

    public static function toSelectArray() : array{
        return array_map(fn($type) => [
            'value' => $type->value,
            'label' => self::getLabel($type),
        ], self::cases());
    }

    public static function getLabel(self $type): string{
        return match($type) {
            self::COMMERCIAL => 'Comercial',
            self::TECHNICAL => 'Técnico',
            self::OPERATIONS => 'Operações',
            self::FINANCIAL => 'Financeiro',
            self::MARKETING => 'Marketing',
            self::COMMUNICATION => 'Comunicação',
        };
    }
}
