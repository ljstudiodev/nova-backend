<?php

namespace App\Enums;

enum AzureBlobDatabaseColumnAliases: string{
    case ATTACHMENTS = 'attachments';
    case ICON = 'icon';
    case LOGO = 'logo';
    case MEDIA = 'media';
    case THUMBNAIL = 'thumbnail';
    case VIDEO = 'video';
    case VIDEO_INTRO = 'video_intro';

    public function getOriginalColumnName(): string{
        return match ($this){
            self::ATTACHMENTS => 'file_path',
            self::ICON => 'icon',
            self::LOGO => 'logo',
            self::MEDIA => 'media_path',
            self::THUMBNAIL => 'thumbnail_path',
            self::VIDEO, self::VIDEO_INTRO => 'video_path',
        };
    }
}
