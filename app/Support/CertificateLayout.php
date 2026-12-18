<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Tenant;

class CertificateLayout
{
    private const DARK_TEXT = '#1a1a1a';
    private const LIGHT_TEXT = '#ffffff';

    /**
     * Cor de texto legível (branco ou escuro) sobre o fundo informado,
     * pela luminância relativa (WCAG). Cor inválida cai no texto branco.
     */
    public static function textColorFor(?string $background): string
    {
        $hex = ltrim((string) $background, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }

        if (!preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            return self::LIGHT_TEXT;
        }

        $luminance = 0.0;
        foreach ([0.2126, 0.7152, 0.0722] as $i => $weight) {
            $channel = hexdec(substr($hex, $i * 2, 2)) / 255;
            $luminance += $weight * ($channel <= 0.03928 ? $channel / 12.92 : (($channel + 0.055) / 1.055) ** 2.4);
        }

        // Escolhe o texto com maior contraste contra o fundo.
        $contrastWithWhite = 1.05 / ($luminance + 0.05);
        $contrastWithDark = ($luminance + 0.05) / 0.0603; // 0.0603 = luminância de #1a1a1a (0.0103) + 0.05

        return $contrastWithDark > $contrastWithWhite ? self::DARK_TEXT : self::LIGHT_TEXT;
    }

    /**
     * "Xh" a partir de courses.workload (horas inteiras, informado pelo instrutor),
     * ou null quando não há carga horária cadastrada.
     */
    public static function workload(?Course $course): ?string
    {
        $hours = (int) ($course?->workload ?? 0);

        return $hours > 0 ? "{$hours}h" : null;
    }

    /**
     * Partes não vazias do rodapé (nome e site/domínio do tenant).
     *
     * @return string[]
     */
    public static function footerParts(?Tenant $tenant): array
    {
        return array_values(array_filter([
            trim((string) $tenant?->name),
            trim((string) $tenant?->domain),
        ], fn ($part) => $part !== ''));
    }

    public static function footerText(?Tenant $tenant): string
    {
        return implode(' • ', self::footerParts($tenant));
    }

    /**
     * Instrutor e supervisor são a mesma pessoa?
     */
    public static function sameSigner($instructor, $supervisor): bool
    {
        return $instructor && $supervisor && $instructor->id === $supervisor->id;
    }
}
