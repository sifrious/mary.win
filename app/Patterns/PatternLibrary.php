<?php

namespace App\Patterns;

use Illuminate\Support\Facades\Route;

/**
 * Read-only loader for the pattern pages.
 *
 * Everything comes from plain PHP files under resources/patterns:
 *   {slug}.php            one pattern (the data contract is in docs/pattern-pages/README.md)
 *   _talks.php            the talks registry
 *   _sources/{group}.php  source ledgers, keyed by S id
 *
 * No database and no session: the files are the whole store.
 */
class PatternLibrary
{
    /** A slug is checked against this before any path is built from it. */
    public const SLUG = '/^[a-z0-9-]+$/D';

    /** Display order for the catalog; a family not listed here sorts after these. */
    public const FAMILIES = [
        'creational' => 'Creational',
        'structural' => 'Structural',
        'behavioral' => 'Behavioral',
        'architectural' => 'Architectural',
        'enterprise' => 'Enterprise',
        'concurrency' => 'Concurrency',
        'rust-idiom' => 'Rust idiom',
    ];

    private string $path;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $patterns = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $sources = null;

    /** @var array<string, array<string, mixed>>|null */
    private ?array $talks = null;

    public function __construct(?string $path = null)
    {
        $this->path = rtrim($path ?? resource_path('patterns'), '/');
    }

    /**
     * Every pattern file, keyed by slug (the file name), sorted by name.
     *
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        if ($this->patterns !== null) {
            return $this->patterns;
        }

        $patterns = [];

        foreach (glob($this->path.'/*.php') ?: [] as $file) {
            $slug = basename($file, '.php');

            if (str_starts_with($slug, '_') || preg_match(self::SLUG, $slug) !== 1) {
                continue;
            }

            $pattern = require $file;

            if (is_array($pattern)) {
                $patterns[$slug] = $pattern;
            }
        }

        uasort($patterns, fn (array $a, array $b): int => strcasecmp(
            (string) ($a['name'] ?? ''),
            (string) ($b['name'] ?? ''),
        ));

        return $this->patterns = $patterns;
    }

    /**
     * One pattern, or null when the slug is malformed or has no file.
     *
     * @return array<string, mixed>|null
     */
    public function find(string $slug): ?array
    {
        if (preg_match(self::SLUG, $slug) !== 1) {
            return null;
        }

        return $this->all()[$slug] ?? null;
    }

    /**
     * Every source ledger merged into one list, keyed by S id, in numeric order.
     * When two files define the same id the first file (by name) wins.
     *
     * @return array<string, array<string, mixed>>
     */
    public function sources(): array
    {
        if ($this->sources !== null) {
            return $this->sources;
        }

        $sources = [];

        foreach (glob($this->path.'/_sources/*.php') ?: [] as $file) {
            $group = require $file;

            if (is_array($group)) {
                $sources += $group;
            }
        }

        uksort($sources, 'strnatcmp');

        return $this->sources = $sources;
    }

    /**
     * The talks registry. A talk that stores a route name gets its url resolved here.
     *
     * @return array<string, array<string, mixed>>
     */
    public function talks(): array
    {
        if ($this->talks !== null) {
            return $this->talks;
        }

        $file = $this->path.'/_talks.php';
        $talks = is_file($file) ? require $file : [];
        $talks = is_array($talks) ? $talks : [];

        foreach ($talks as $key => $talk) {
            $route = $talk['route'] ?? null;

            if (($talk['url'] ?? null) === null && is_string($route) && Route::has($route)) {
                $talks[$key]['url'] = route($route);
            }
        }

        return $this->talks = $talks;
    }

    /**
     * Patterns grouped by family, families in catalog order.
     *
     * @return array<string, array{label: string, patterns: array<string, array<string, mixed>>}>
     */
    public function byFamily(): array
    {
        $groups = [];

        foreach ($this->all() as $slug => $pattern) {
            $family = (string) ($pattern['family'] ?? 'other');
            $groups[$family]['label'] ??= self::FAMILIES[$family] ?? ucfirst(str_replace('-', ' ', $family));
            $groups[$family]['patterns'][$slug] = $pattern;
        }

        $order = array_flip(array_keys(self::FAMILIES));

        uksort($groups, fn (string $a, string $b): int => [$order[$a] ?? PHP_INT_MAX, $a] <=> [$order[$b] ?? PHP_INT_MAX, $b]);

        return $groups;
    }

    /**
     * Patterns grouped by talk, talks in registry order. Inside a talk the
     * patterns follow the first number in each `where` ("pattern 7 of 9",
     * "chapter 06"); entries without a number come after, by name.
     *
     * @return array<string, array{talk: array<string, mixed>, patterns: list<array{slug: string, name: string, where: string}>}>
     */
    public function byTalk(): array
    {
        $groups = [];

        foreach ($this->all() as $slug => $pattern) {
            foreach ((array) ($pattern['talks'] ?? []) as $entry) {
                $key = is_array($entry) ? ($entry['talk'] ?? null) : null;

                if (! is_string($key)) {
                    continue;
                }

                $groups[$key][] = [
                    'slug' => $slug,
                    'name' => (string) ($pattern['name'] ?? $slug),
                    'where' => (string) ($entry['where'] ?? ''),
                ];
            }
        }

        $talks = $this->talks();
        $ordered = [];

        foreach (array_unique([...array_keys($talks), ...array_keys($groups)]) as $key) {
            if (! isset($groups[$key])) {
                continue;
            }

            $rows = $groups[$key];

            usort($rows, fn (array $a, array $b): int => [self::position($a['where']), $a['name']] <=> [self::position($b['where']), $b['name']]);

            $ordered[$key] = ['talk' => $talks[$key] ?? ['title' => $key], 'patterns' => $rows];
        }

        return $ordered;
    }

    /**
     * Every source cited by any pattern (bibliography or example), in numeric
     * order. An id missing from the ledgers is kept, with a null entry.
     *
     * @return array<string, array<string, mixed>|null>
     */
    public function citedSources(): array
    {
        $sources = $this->sources();
        $cited = [];

        foreach ($this->all() as $pattern) {
            foreach (['bibliography', 'examples'] as $field) {
                foreach ((array) ($pattern[$field] ?? []) as $entry) {
                    $id = is_array($entry) ? ($entry['source'] ?? null) : null;

                    if (is_string($id) && $id !== '') {
                        $cited[$id] = $sources[$id] ?? null;
                    }
                }
            }
        }

        uksort($cited, 'strnatcmp');

        return $cited;
    }

    private static function position(string $where): int
    {
        return preg_match('/\d+/', $where, $match) === 1 ? (int) $match[0] : PHP_INT_MAX;
    }
}
