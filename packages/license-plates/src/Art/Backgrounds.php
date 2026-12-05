<?php

declare(strict_types=1);

namespace LicensePlates\Art;

/**
 * Presentation-only lookup for the downloadable plate backgrounds.
 * Game rules never consult this; a missing file falls back to generic.svg.
 */
final class Backgrounds
{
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

    private static function normalize(string $code): string
    {
        $code = strtoupper(trim($code));

        if ($code === 'GENERIC') {
            return 'generic';
        }

        return $code;
    }
}
