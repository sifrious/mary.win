<?php

declare(strict_types=1);

namespace LicensePlates;

use LicensePlates\Core\Dictionary;

/**
 * Loader for the reference word list (STATE.md: Word) — the ENABLE list,
 * ~172k entries. This is I/O, so it lives beside the pure core, never in it;
 * the core {@see Dictionary} only ever receives strings.
 */
final class WordList
{
    private const PATH = __DIR__.'/../resources/words.txt';

    private static ?Dictionary $memo = null;

    public static function dictionary(): Dictionary
    {
        if (self::$memo === null) {
            $lines = file(self::PATH, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            self::$memo = new Dictionary($lines === false ? [] : $lines);
        }

        return self::$memo;
    }
}
