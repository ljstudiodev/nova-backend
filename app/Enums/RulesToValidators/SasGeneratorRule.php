<?php

namespace App\Enums\RulesToValidators;

enum SasGeneratorRule: string
{
    case UPLOAD_ATTACHMENT = 'upload_attachment';
    case UPLOAD_IMAGE = 'upload_image';
    case UPLOAD_VIDEO = 'upload_video';
    case UPLOAD_VIDEO_INTRO = 'upload_video_intro';
    case UPLOAD_ICON = 'upload_icon';
    case READ = 'read';
    case DELETE = 'delete';
}
