<?php

namespace App\Patterns;

use Illuminate\Support\HtmlString;

/**
 * Turns a prose field from a pattern file into safe HTML.
 *
 * The text is escaped first; only then do `backticks` become <code>, so
 * nothing in a data file can introduce markup of its own.
 */
class Prose
{
    public static function inline(?string $text): HtmlString
    {
        $escaped = e($text ?? '', false);

        return new HtmlString(preg_replace('/`([^`\n]+)`/', '<code>$1</code>', $escaped) ?? $escaped);
    }

    /**
     * A field may be one string or a list of paragraphs; a blank line inside
     * a string also starts a new paragraph.
     *
     * @return list<string>
     */
    public static function paragraphs(mixed $value): array
    {
        $paragraphs = [];

        foreach (is_array($value) ? $value : [$value] as $chunk) {
            if (! is_string($chunk)) {
                continue;
            }

            foreach (preg_split('/\R\s*\R/', trim($chunk)) ?: [] as $paragraph) {
                if (trim($paragraph) !== '') {
                    $paragraphs[] = trim($paragraph);
                }
            }
        }

        return $paragraphs;
    }
}
