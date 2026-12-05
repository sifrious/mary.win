<?php

declare(strict_types=1);

namespace LicensePlates\Art;

/**
 * Presentation-only lookup for the downloadable plate backgrounds.
 * Game rules never consult this; a missing file falls back to generic.svg.
 */
final class Backgrounds
{
    /** Game letter ink on a light field. */
    public const LETTER_INK_DARK = '#1a1a1a';

    /** Game letter ink on a dark field. */
    public const LETTER_INK_LIGHT = '#ffffff';

    /** Inclusive top of the central letter band in the 1200×600 viewBox. */
    public const LETTER_BAND_TOP = 170;

    /** Exclusive bottom of the central letter band in the 1200×600 viewBox. */
    public const LETTER_BAND_BOTTOM = 470;

    /** @var array<string, array{name: string, ink: string, field: string}>|null */
    private static ?array $catalog = null;

    public static function directory(): string
    {
        return dirname(__DIR__, 2).'/resources/plates';
    }

    /** @return array<string, array{name: string, ink: string, field: string}> */
    public static function catalog(): array
    {
        if (self::$catalog === null) {
            /** @var array<string, array{name: string, ink: string, field: string}> $catalog */
            $catalog = require dirname(__DIR__, 2).'/resources/plate-backgrounds.php';
            self::$catalog = $catalog;
        }

        return self::$catalog;
    }

    public static function fileName(string $code): string
    {
        $normalized = self::normalize($code);

        if ($normalized === 'generic') {
            return 'generic.svg';
        }

        $catalog = self::catalog();

        if ($normalized !== '' && isset($catalog[$normalized])) {
            return strtolower($normalized).'.svg';
        }

        return 'generic.svg';
    }

    public static function pathFor(string $code): string
    {
        $path = self::directory().'/'.self::fileName($code);

        return is_file($path) ? $path : self::directory().'/generic.svg';
    }

    /** Public URL path for the matching background, or the generic fallback. */
    public static function urlPath(string $code): string
    {
        return '/games/license-plates/plates/'.self::fileName($code);
    }

    /** 'dark' letters on a light field, or 'light' letters on a dark field. */
    public static function ink(string $code): string
    {
        $entry = self::catalog()[self::normalize($code)] ?? null;

        return ($entry['ink'] ?? 'dark') === 'light' ? 'light' : 'dark';
    }

    /** Calm center color, used as a CSS fallback behind the SVG. */
    public static function field(string $code): string
    {
        $entry = self::catalog()[self::normalize($code)] ?? null;

        return $entry['field'] ?? '#d9d4c8';
    }

    /**
     * Resolve a request code to an existing file, or null if it is not a known plate.
     *
     * @return array{code: string, path: string, filename: string}|null
     */
    public static function resolve(string $code): ?array
    {
        $normalized = self::normalize($code);

        if ($normalized === 'generic') {
            $filename = 'generic.svg';
        } elseif (isset(self::catalog()[$normalized])) {
            $filename = strtolower($normalized).'.svg';
        } else {
            return null;
        }

        $path = self::directory().'/'.$filename;

        if (! is_file($path)) {
            return null;
        }

        return [
            'code' => $normalized === 'generic' ? 'generic' : $normalized,
            'path' => $path,
            'filename' => $filename,
        ];
    }

    /** The hex ink the game paints over this plate's letters and digits. */
    public static function letterInkHex(string $code): string
    {
        return self::ink($code) === 'light' ? self::LETTER_INK_LIGHT : self::LETTER_INK_DARK;
    }

    /**
     * WCAG 2 contrast ratio of two #RRGGBB (or #RGB) colors.
     */
    public static function contrastRatio(string $a, string $b): float
    {
        $l1 = self::relativeLuminance($a);
        $l2 = self::relativeLuminance($b);
        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    public static function relativeLuminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $n = hexdec($hex);
        $channels = [($n >> 16) & 0xFF, ($n >> 8) & 0xFF, $n & 0xFF];
        $lin = [];
        foreach ($channels as $c) {
            $s = $c / 255;
            $lin[] = $s <= 0.04045 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        }

        return 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
    }

    private static function normalize(string $code): string
    {
        $code = strtoupper(trim($code));

        if ($code === 'GENERIC') {
            return 'generic';
        }

        return $code;
    }
}
