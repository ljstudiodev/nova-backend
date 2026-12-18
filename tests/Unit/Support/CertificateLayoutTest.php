<?php

namespace Tests\Unit\Support;

use App\Models\Course;
use App\Models\Tenant;
use App\Models\User;
use App\Support\CertificateLayout;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class CertificateLayoutTest extends TestCase
{
    private const DARK = '#1a1a1a';
    private const LIGHT = '#ffffff';

    public static function backgrounds(): array
    {
        return [
            'dark 6 digits' => ['#112233', self::LIGHT],
            'light 6 digits' => ['#ffff99', self::DARK],
            'without hash' => ['ffff99', self::DARK],
            'uppercase' => ['#FFFF99', self::DARK],
            'white' => ['#ffffff', self::DARK],
            'black' => ['#000000', self::LIGHT],
            'light 3 digits' => ['#ff9', self::DARK],
            'dark 3 digits' => ['#123', self::LIGHT],
            'null' => [null, self::LIGHT],
            'empty' => ['', self::LIGHT],
            'wrong length' => ['#12345', self::LIGHT],
            'not hexadecimal' => ['#zzzzzz', self::LIGHT],
            'color name' => ['yellow', self::LIGHT],
        ];
    }

    #[Test]
    #[DataProvider('backgrounds')]
    public function text_color_is_chosen_by_contrast_and_falls_back_to_white(?string $background, string $expected)
    {
        $this->assertSame($expected, CertificateLayout::textColorFor($background));
    }

    #[Test]
    public function three_digit_hex_is_expanded_like_its_six_digit_equivalent()
    {
        $this->assertSame(CertificateLayout::textColorFor('#ffee99'), CertificateLayout::textColorFor('#fe9'));
        $this->assertSame(CertificateLayout::textColorFor('#112233'), CertificateLayout::textColorFor('#123'));
    }

    #[Test]
    public function workload_is_null_without_course_or_hours()
    {
        $this->assertNull(CertificateLayout::workload(null));
        $this->assertNull(CertificateLayout::workload(new Course(['workload' => 0])));
        $this->assertNull(CertificateLayout::workload(new Course()));
    }

    #[Test]
    public function workload_is_printed_in_whole_hours()
    {
        $this->assertSame('8h', CertificateLayout::workload(new Course(['workload' => 8])));
        $this->assertSame('120h', CertificateLayout::workload(new Course(['workload' => 120])));
    }

    #[Test]
    public function footer_joins_only_the_filled_parts()
    {
        $this->assertSame('Acme • acme.com', CertificateLayout::footerText(new Tenant(['name' => 'Acme', 'domain' => 'acme.com'])));
        $this->assertSame('Acme', CertificateLayout::footerText(new Tenant(['name' => 'Acme', 'domain' => '  '])));
        $this->assertSame('acme.com', CertificateLayout::footerText(new Tenant(['name' => '', 'domain' => 'acme.com'])));
        $this->assertSame('', CertificateLayout::footerText(new Tenant(['name' => '', 'domain' => null])));
        $this->assertSame('', CertificateLayout::footerText(null));
        $this->assertSame([], CertificateLayout::footerParts(null));
    }

    #[Test]
    public function same_signer_requires_both_users_to_be_the_same()
    {
        $a = new User();
        $a->id = 1;
        $b = new User();
        $b->id = 2;
        $sameAsA = new User();
        $sameAsA->id = 1;

        $this->assertTrue(CertificateLayout::sameSigner($a, $sameAsA));
        $this->assertFalse(CertificateLayout::sameSigner($a, $b));
        $this->assertFalse(CertificateLayout::sameSigner($a, null));
        $this->assertFalse(CertificateLayout::sameSigner(null, $a));
        $this->assertFalse(CertificateLayout::sameSigner(null, null));
    }
}
