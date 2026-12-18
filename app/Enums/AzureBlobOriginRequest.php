<?php

namespace App\Enums;

use App\Models\Course;
use App\Models\Entity;
use App\Models\Lesson;
use App\Models\LessonAttachment;
use App\Models\Newsletter;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Model;

enum AzureBlobOriginRequest :string
{
    case ENTITY = 'entities';
    case NEWSLETTER = 'newsletters';
    case LESSON = 'lessons';
    case LESSON_ATTACHMENTS = 'lesson_attachments';
    case TENANT = 'tenants';
    case COURSE = 'courses';

    public static function toArray(): array{
        return [
            self::ENTITY->value,
            self::NEWSLETTER->value,
            self::LESSON->value,
            self::LESSON_ATTACHMENTS->value,
            self::TENANT->value,
            self::COURSE->value,
        ];
    }

    public static function toArrayAllowedOriginAttachment(): array{
        return [
            self::LESSON->value
        ];
    }

    public static function toArrayAllowedOriginImage(): array{
        return [
            self::ENTITY->value,
            self::TENANT->value,
            self::LESSON->value,
            self::NEWSLETTER->value,
            self::COURSE->value
        ];
    }

    public static function toArrayAllowedOriginVideo(): array{
        return [
            self::LESSON->value,
        ];
    }

    public static function toArrayAllowedOriginVideoIntro(): array{
        return [
            self::TENANT->value,
            self::COURSE->value
        ];
    }

    public static function toArrayAllowedOriginIcon(): array{
        return [
            self::TENANT->value
        ];
    }

    public static function toArrayAllowedOriginRelationAttachments(): array{
        return [
            self::LESSON_ATTACHMENTS->value
        ];
    }

    public static function toArrayAllowedAnyMedia(): array{
        return [
            self::ENTITY->value,
            self::TENANT->value,
            self::LESSON->value,
            self::LESSON_ATTACHMENTS->value,
            self::NEWSLETTER->value,
            self::COURSE->value
        ];
    }

    public function getModelFromOrigin(): Model{
        return match ($this){
            self::ENTITY => new Entity(),
            self::NEWSLETTER => new Newsletter(),
            self::LESSON => new Lesson(),
            self::LESSON_ATTACHMENTS => new LessonAttachment(),
            self::TENANT => new Tenant(),
            self::COURSE => new Course(),
        };
    }
}
