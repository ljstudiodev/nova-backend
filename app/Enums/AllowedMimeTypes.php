<?php

namespace App\Enums;

enum AllowedMimeTypes: string
{
    case JPEG = 'image/jpeg';
    case PNG  = 'image/png';
    case SVG  = 'image/svg+xml';
    case PDF  = 'application/pdf';
    case MP4  = 'video/mp4';
    case ZIP = 'application/zip';
    case ICO = 'image/x-icon';
    case ICO_MICROSOFT = 'image/vnd.microsoft.icon';

    public static function toArrayImageMimes() : array{
        return [
            self::JPEG->value,
            self::PNG->value,
            self::SVG->value,
        ];
    }

    public static function toArrayAttachmentMimes() : array{
        return [
            self::PDF->value,
            self::ZIP->value,
        ];
    }

    public static function toArrayVideoMimes(): array{
        return [
            self::MP4->value,
        ];
    }

    public static function toArrayIconMimes(): array{
        return [
            self::ICO->value,
            self::ICO_MICROSOFT->value
        ];
    }

    public static function getExtensionsForMime(string $mime): array
    {
        return match($mime) {
            'image/jpeg'       => [AllowedExtensionTypes::JPEG->value, AllowedExtensionTypes::JPG->value],
            'image/png'        => [AllowedExtensionTypes::PNG->value],
            'image/svg+xml'    => [AllowedExtensionTypes::SVG->value],
            'application/pdf'  => [AllowedExtensionTypes::PDF->value],
            'application/zip'  => [AllowedExtensionTypes::ZIP->value],
            'video/mp4'        => [AllowedExtensionTypes::MP4->value],
            'image/x-icon', 'image/vnd.microsoft.icon' => [AllowedExtensionTypes::ICO->value],
            default            => []
        };
    }
}

