<?php

namespace App\Enums;

enum AllowedExtensionTypes: string
{
    case JPEG = 'jpeg';
    case JPG = 'jpg';
    case PNG  = 'png';
    case SVG  = 'svg';
    case PDF  = 'pdf';
    case MP4  = 'mp4';
    case ZIP  = 'zip';
    case ICO = 'ico';

    public static function toArrayAllowedExtensionsAttachment(): array{
        return [
            self::ZIP->value,
            self::PDF->value
        ];
    }

    public static function toArrayAllowedExtensionsImage(): array{
        return [
            self::PNG->value,
            self::JPEG->value,
            self::JPG->value,
            self::SVG->value,
        ];
    }

    public static function toArrayAllowedExtensionsVideo(): array{
        return [
            self::MP4->value,
        ];
    }

    public static function toArrayAllowedExtensionIcon(): array{
        return [
            self::ICO->value,
        ];
    }
}

