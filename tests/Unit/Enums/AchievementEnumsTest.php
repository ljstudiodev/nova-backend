<?php

namespace Tests\Unit\Enums;

use App\Enums\AchievementBackgroundColors;
use App\Enums\AchievementIcons;
use App\Enums\AchievementLevels;
use App\Enums\AchievementMetrics;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AchievementEnumsTest extends TestCase
{
    #[Test]
    public function achievement_metrics_to_array_contains_every_case_exactly_once()
    {
        $expected = array_map(fn ($case) => $case->value, AchievementMetrics::cases());

        $this->assertEqualsCanonicalizing($expected, AchievementMetrics::toArray());
        $this->assertCount(count(AchievementMetrics::cases()), array_unique(AchievementMetrics::toArray()));
    }

    #[Test]
    public function achievement_levels_to_array_contains_every_case_exactly_once()
    {
        $expected = array_map(fn ($case) => $case->value, AchievementLevels::cases());

        $this->assertEqualsCanonicalizing($expected, AchievementLevels::toArray());
        $this->assertCount(count(AchievementLevels::cases()), array_unique(AchievementLevels::toArray()));
    }

    #[Test]
    public function achievement_icons_to_array_contains_every_case_exactly_once()
    {
        $expected = array_map(fn ($case) => $case->value, AchievementIcons::cases());

        $this->assertEqualsCanonicalizing($expected, AchievementIcons::toArray());
        $this->assertCount(count(AchievementIcons::cases()), array_unique(AchievementIcons::toArray()));
    }

    #[Test]
    public function achievement_background_colors_to_array_contains_every_case_exactly_once()
    {
        $expected = array_map(fn ($case) => $case->value, AchievementBackgroundColors::cases());

        $this->assertEqualsCanonicalizing($expected, AchievementBackgroundColors::toArray());
        $this->assertCount(count(AchievementBackgroundColors::cases()), array_unique(AchievementBackgroundColors::toArray()));
    }

    #[Test]
    public function achievement_background_colors_include_white_for_non_platinum_levels()
    {
        $this->assertSame('#ffffff', AchievementBackgroundColors::WHITE->value);
        $this->assertContains('#ffffff', AchievementBackgroundColors::toArray());
    }

    #[Test]
    public function every_achievement_background_color_is_a_hex_color_with_hash_prefix()
    {
        foreach (AchievementBackgroundColors::cases() as $case) {
            $this->assertMatchesRegularExpression(
                '/^#[0-9a-fA-F]{6}$/',
                $case->value,
                "{$case->name} ({$case->value}) deve ser um hex color no formato #RRGGBB."
            );
        }
    }
}
