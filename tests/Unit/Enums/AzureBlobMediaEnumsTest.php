<?php

namespace Tests\Unit\Enums;

use App\Enums\AllowedExtensionTypes;
use App\Enums\AllowedMimeTypes;
use App\Enums\AzureBlobDatabaseColumnAliases;
use App\Enums\AzureBlobOriginRequest;
use App\Models\Course;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AzureBlobMediaEnumsTest extends TestCase
{
    // ── Icon: mimes e extensão ─────────────────────────────

    #[Test]
    public function it_allows_both_ico_mimes(): void
    {
        $this->assertEqualsCanonicalizing(
            ['image/x-icon', 'image/vnd.microsoft.icon'],
            AllowedMimeTypes::toArrayIconMimes()
        );
    }

    #[Test]
    #[DataProvider('icoMimes')]
    public function it_maps_both_ico_mimes_to_the_ico_extension(string $mime): void
    {
        $this->assertSame(['ico'], AllowedMimeTypes::getExtensionsForMime($mime));
    }

    public static function icoMimes(): array
    {
        return [
            'image/x-icon'             => ['image/x-icon'],
            'image/vnd.microsoft.icon' => ['image/vnd.microsoft.icon'],
        ];
    }

    #[Test]
    public function it_allows_only_the_ico_extension_for_icons(): void
    {
        $this->assertSame(['ico'], AllowedExtensionTypes::toArrayAllowedExtensionIcon());
    }

    #[Test]
    public function ico_mimes_are_not_treated_as_regular_images(): void
    {
        $this->assertEmpty(array_intersect(AllowedMimeTypes::toArrayIconMimes(), AllowedMimeTypes::toArrayImageMimes()));
    }

    #[Test]
    public function the_webhook_content_type_enum_accepts_both_ico_mimes(): void
    {
        $this->assertNotNull(AllowedMimeTypes::tryFrom('image/x-icon'));
        $this->assertNotNull(AllowedMimeTypes::tryFrom('image/vnd.microsoft.icon'));
    }

    // ── Origens permitidas por tipo de upload ──────────────

    #[Test]
    public function icons_are_only_allowed_for_tenants(): void
    {
        $this->assertSame(['tenants'], AzureBlobOriginRequest::toArrayAllowedOriginIcon());
    }

    #[Test]
    public function regular_videos_are_only_allowed_for_lessons(): void
    {
        $this->assertSame(['lessons'], AzureBlobOriginRequest::toArrayAllowedOriginVideo());
    }

    #[Test]
    public function video_intros_are_allowed_for_courses_and_tenants(): void
    {
        $this->assertEqualsCanonicalizing(['courses', 'tenants'], AzureBlobOriginRequest::toArrayAllowedOriginVideoIntro());
    }

    #[Test]
    public function course_images_and_deletes_are_allowed(): void
    {
        $this->assertContains('courses', AzureBlobOriginRequest::toArrayAllowedOriginImage());
        $this->assertContains('courses', AzureBlobOriginRequest::toArrayAllowedAnyMedia());
        $this->assertContains('courses', AzureBlobOriginRequest::toArray());
    }

    #[Test]
    public function the_course_origin_resolves_to_the_course_model(): void
    {
        $this->assertInstanceOf(Course::class, AzureBlobOriginRequest::COURSE->getModelFromOrigin());
        $this->assertSame('courses', AzureBlobOriginRequest::COURSE->getModelFromOrigin()->getTable());
    }

    // ── Aliases -> colunas ─────────────────────────────────

    #[Test]
    #[DataProvider('aliasColumns')]
    public function it_maps_each_alias_to_its_column(AzureBlobDatabaseColumnAliases $alias, string $column): void
    {
        $this->assertSame($column, $alias->getOriginalColumnName());
    }

    public static function aliasColumns(): array
    {
        return [
            'video'       => [AzureBlobDatabaseColumnAliases::VIDEO, 'video_path'],
            'video_intro' => [AzureBlobDatabaseColumnAliases::VIDEO_INTRO, 'video_path'],
            'thumbnail'   => [AzureBlobDatabaseColumnAliases::THUMBNAIL, 'thumbnail_path'],
            'icon'        => [AzureBlobDatabaseColumnAliases::ICON, 'icon'],
            'logo'        => [AzureBlobDatabaseColumnAliases::LOGO, 'logo'],
            'attachments' => [AzureBlobDatabaseColumnAliases::ATTACHMENTS, 'file_path'],
        ];
    }

    #[Test]
    public function the_video_intro_alias_uses_the_snake_case_value_sent_by_the_client(): void
    {
        $this->assertSame('video_intro', AzureBlobDatabaseColumnAliases::VIDEO_INTRO->value);
        $this->assertSame(AzureBlobDatabaseColumnAliases::VIDEO_INTRO, AzureBlobDatabaseColumnAliases::from('video_intro'));
    }

    #[Test]
    public function every_alias_resolves_to_a_column_without_throwing(): void
    {
        foreach (AzureBlobDatabaseColumnAliases::cases() as $alias) {
            $this->assertNotEmpty($alias->getOriginalColumnName(), "Alias {$alias->value} has no column.");
        }
    }
}
