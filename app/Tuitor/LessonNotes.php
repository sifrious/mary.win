<?php

namespace App\Tuitor;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * Splits a lesson's notes into the parts the lesson page lays out, and renders
 * Markdown to HTML.
 *
 * Course notes are plain Markdown: `# Title`, a lede, the body in `##`
 * sections, then `## Try it in tuitor`, `## Sources` and `## Not verified`.
 * The title is dropped (the page's h1 comes from course.json); the three named
 * sections are pulled out; everything else stays in the body, in order.
 */
class LessonNotes
{
    /** Named sections, by lowercased heading. */
    private const NAMED = [
        'try it in tuitor' => 'try',
        'sources' => 'sources',
        'not verified' => 'unverified',
    ];

    /**
     * @return array{body: string, try: ?string, sources: ?string, unverified: ?string}
     */
    public static function parse(string $markdown): array
    {
        $parts = ['body' => '', 'try' => null, 'sources' => null, 'unverified' => null];
        $current = 'body';
        $fence = null;
        $titleSeen = false;

        foreach (preg_split('/\R/', $markdown) ?: [] as $line) {
            if (preg_match('/^\s{0,3}(`{3,}|~{3,})/', $line, $match) === 1) {
                $marker = $match[1][0];
                $fence = $fence === null ? $marker : ($fence === $marker ? null : $fence);
            }

            if ($fence === null && ! $titleSeen && preg_match('/^#\s+\S/', $line) === 1) {
                $titleSeen = true;

                continue;
            }

            if ($fence === null && preg_match('/^##\s+(.+?)\s*#*\s*$/', $line, $match) === 1) {
                $named = self::NAMED[Str::lower($match[1])] ?? null;

                if ($named !== null) {
                    $current = $named;
                    $parts[$current] = '';

                    continue;
                }

                if ($current !== 'body') {
                    // A section after the named ones belongs to the body again.
                    $current = 'body';
                }
            }

            $parts[$current] .= $line."\n";
        }

        return array_map(fn (?string $part): ?string => $part === null ? null : trim($part), $parts);
    }

    /** Markdown to HTML. Raw HTML in the notes is shown as text, and unsafe links are dropped. */
    public static function html(?string $markdown): HtmlString
    {
        return new HtmlString(Str::markdown((string) $markdown, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]));
    }
}
