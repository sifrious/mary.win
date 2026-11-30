<?php

use App\Patterns\PatternLibrary;
use App\Patterns\Prose;

/*
| The pattern pages are read from resources/patterns/*.php. Nothing here
| writes to disk: every test iterates over whatever pattern files exist, so
| the contract checks keep working as files are added.
*/

/** Fields every pattern file must carry (docs/pattern-pages/README.md). */
const PATTERN_REQUIRED = [
    'slug', 'name', 'family', 'lineage', 'aka', 'lede', 'scope', 'scene', 'body', 'talks',
    'examples', 'turn', 'testing', 'tldr', 'related', 'bibliography', 'unverified',
];

const PATTERN_FAMILIES = ['creational', 'structural', 'behavioral', 'architectural', 'concurrency', 'rust-idiom', 'enterprise'];
const PATTERN_ORIGINS = ['laravel', 'nativephp', 'rust', 'own', 'book'];
const PATTERN_CLASSES = ['source-derived', 'documented', 'executed', 'conceptual'];
const PATTERN_BASES = ['read', 'title-only'];

function patternLibrary(): PatternLibrary
{
    return new PatternLibrary;
}

/**
 * Every string in a pattern file, flattened, as "path => text".
 *
 * @return array<string, string>
 */
function patternStrings(mixed $value, string $path = ''): array
{
    if (is_string($value)) {
        return [$path => $value];
    }

    $strings = [];

    foreach (is_array($value) ? $value : [] as $key => $child) {
        $strings += patternStrings($child, $path === '' ? (string) $key : $path.'.'.$key);
    }

    return $strings;
}

/**
 * The prose fields of a pattern (code excerpts left out), as "path => text".
 *
 * @return array<string, string>
 */
function patternProse(array $pattern): array
{
    $examples = array_map(
        fn ($example) => is_array($example) ? array_diff_key($example, ['code' => true]) : $example,
        (array) ($pattern['examples'] ?? []),
    );

    return patternStrings(['examples' => $examples] + $pattern);
}

test('there is at least one pattern file and its slug matches its file name', function () {
    $patterns = patternLibrary()->all();

    expect($patterns)->not->toBeEmpty();

    foreach ($patterns as $slug => $pattern) {
        expect($pattern['slug'] ?? null)->toBe($slug);
    }
});

test('the index renders and lists every pattern file present', function () {
    $response = $this->get('/patterns')->assertOk();

    foreach (patternLibrary()->all() as $slug => $pattern) {
        $response
            ->assertSee(route('patterns.show', $slug).'"', false)
            ->assertSee($pattern['name']);
    }
});

test('the index lists every cited source and every talk that has a pattern', function () {
    $library = patternLibrary();
    $response = $this->get('/patterns')->assertOk();

    foreach (array_keys($library->citedSources()) as $id) {
        $response->assertSee('id="'.$id.'"', false);
    }

    foreach ($library->byTalk() as $group) {
        $response->assertSee($group['talk']['title']);
    }
});

test('every pattern page returns 200 with its name and its sections', function () {
    foreach (patternLibrary()->all() as $slug => $pattern) {
        $response = $this->get('/patterns/'.$slug);

        $response->assertOk()->assertSee($pattern['name']);

        $text = html_entity_decode(preg_replace('/\s+/', ' ', strip_tags($response->getContent())), ENT_QUOTES | ENT_HTML5);

        expect($text)->toContain('PATTERN — '.Str::upper($pattern['lineage']));

        if (! empty($pattern['talks'])) {
            expect($text)->toContain('Where the talks meet it.');
        }

        if (! empty($pattern['examples'])) {
            expect($text)->toContain('In existing code.')->toContain('Example 1. ');
        }

        if (! empty($pattern['unverified'])) {
            expect($text)->toContain('Not verified.');
        }

        $titleOnly = collect($pattern['talks'] ?? [])->where('basis', 'title-only')->count();

        expect(substr_count($response->getContent(), '>TITLE ONLY<'))->toBe($titleOnly, $slug);
    }
});

test('every pattern page has one main, one h1 and no skipped heading level', function () {
    $urls = array_map(fn ($slug) => '/patterns/'.$slug, array_keys(patternLibrary()->all()));

    foreach (['/patterns', ...$urls] as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        expect(substr_count($html, '<main'))->toBe(1, $url);
        expect(preg_match_all('/<h1[\s>]/', $html))->toBe(1, $url);

        preg_match_all('/<h([1-6])[\s>]/', $html, $matches);

        $previous = 0;

        foreach (array_map('intval', $matches[1]) as $level) {
            expect($level)->toBeLessThanOrEqual($previous + 1, $url.' jumps from h'.$previous.' to h'.$level);
            $previous = $level;
        }
    }
});

test('the pages carry canonical, og and twitter meta and no csrf token', function () {
    $urls = ['/patterns' => route('patterns.index')];

    foreach (array_keys(patternLibrary()->all()) as $slug) {
        $urls['/patterns/'.$slug] = route('patterns.show', $slug);
    }

    foreach ($urls as $url => $canonical) {
        $this->get($url)
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$canonical.'"', false)
            ->assertSee('<meta property="og:url" content="'.$canonical.'"', false)
            ->assertSee('<meta property="og:title"', false)
            ->assertSee('<meta property="og:description"', false)
            ->assertSee('<meta name="twitter:card"', false)
            ->assertDontSee('csrf-token', false);
    }
});

test('an unknown slug is a 404', function () {
    $this->get('/patterns/no-such-pattern')->assertNotFound();
});

test('a traversal slug is a 404', function () {
    $this->get('/patterns/..%2F..%2F.env')->assertNotFound();
    $this->get('/patterns/_talks')->assertNotFound();
    $this->get('/patterns/Strategy.php')->assertNotFound();
});

test('the loader refuses a malformed slug before it reaches the filesystem', function () {
    $library = patternLibrary();

    foreach (['../../.env', '..', '_talks', '_sources/base', 'Strategy', 'strategy.php', '', "strategy\n"] as $slug) {
        expect($library->find($slug))->toBeNull();
    }
});

test('prose is escaped before backticks become code', function () {
    expect((string) Prose::inline('a `Result<Output, StartError>` & <script>alert(1)</script>'))
        ->toBe('a <code>Result&lt;Output, StartError&gt;</code> &amp; &lt;script&gt;alert(1)&lt;/script&gt;');
});

test('a pattern with only a name still renders', function () {
    $html = view('patterns.show', [
        'slug' => 'bare',
        'pattern' => ['name' => 'Bare'],
        'patterns' => [],
        'talks' => [],
        'sources' => [],
    ])->render();

    expect($html)->toContain('Bare')->not->toContain('Bibliography');
});

test('every pattern file satisfies the data contract', function () {
    $library = patternLibrary();
    $talks = $library->talks();
    $sources = $library->sources();
    $problems = [];

    foreach ($library->all() as $slug => $pattern) {
        $fail = function (string $message) use (&$problems, $slug) {
            $problems[] = $slug.': '.$message;
        };

        foreach (PATTERN_REQUIRED as $key) {
            if (! array_key_exists($key, $pattern)) {
                $fail('missing key '.$key);
            }
        }

        foreach (['name', 'lineage', 'lede', 'scope', 'scene', 'turn', 'testing', 'tldr'] as $key) {
            if (! is_string($pattern[$key] ?? null) || trim($pattern[$key]) === '') {
                $fail($key.' must be a non-empty string');
            }
        }

        foreach (['aka', 'body', 'talks', 'examples', 'related', 'bibliography', 'unverified'] as $key) {
            if (! is_array($pattern[$key] ?? null)) {
                $fail($key.' must be an array');
            }
        }

        if (! in_array($pattern['family'] ?? null, PATTERN_FAMILIES, true)) {
            $fail('family is not one of '.implode(', ', PATTERN_FAMILIES));
        }

        foreach (['body', 'talks', 'examples', 'bibliography'] as $key) {
            if (empty($pattern[$key])) {
                $fail($key.' is empty');
            }
        }

        foreach ((array) ($pattern['talks'] ?? []) as $i => $entry) {
            foreach (['talk', 'where', 'said', 'basis'] as $key) {
                if (! is_string($entry[$key] ?? null) || trim($entry[$key]) === '') {
                    $fail("talks.$i.$key is missing");
                }
            }

            if (! isset($talks[$entry['talk'] ?? ''])) {
                $fail("talks.$i.talk is not in the registry: ".($entry['talk'] ?? 'null'));
            }

            if (! in_array($entry['basis'] ?? null, PATTERN_BASES, true)) {
                $fail("talks.$i.basis is not read or title-only");
            }
        }

        foreach ((array) ($pattern['examples'] ?? []) as $i => $example) {
            foreach (['caption', 'origin', 'class', 'locator', 'walkthrough', 'source'] as $key) {
                if (! is_string($example[$key] ?? null) || trim($example[$key]) === '') {
                    $fail("examples.$i.$key is missing");
                }
            }

            if (! in_array($example['origin'] ?? null, PATTERN_ORIGINS, true)) {
                $fail("examples.$i.origin is not one of ".implode(', ', PATTERN_ORIGINS));
            }

            if (! in_array($example['class'] ?? null, PATTERN_CLASSES, true)) {
                $fail("examples.$i.class is not one of ".implode(', ', PATTERN_CLASSES));
            }

            if (! isset($sources[$example['source'] ?? ''])) {
                $fail("examples.$i.source is not in the merged sources: ".($example['source'] ?? 'null'));
            }

            if (! array_key_exists('code', (array) $example)) {
                $fail("examples.$i.code is missing (use null for no excerpt)");
            } elseif ($example['code'] !== null) {
                if (! is_string($example['code']) || trim($example['code']) === '') {
                    $fail("examples.$i.code must be a non-empty string or null");
                } elseif (($lines = substr_count(rtrim($example['code'], "\r\n"), "\n") + 1) > 14) {
                    $fail("examples.$i.code is $lines lines; the limit is 14");
                }
            }
        }

        foreach ((array) ($pattern['bibliography'] ?? []) as $i => $entry) {
            if (! isset($sources[$entry['source'] ?? ''])) {
                $fail("bibliography.$i.source is not in the merged sources: ".($entry['source'] ?? 'null'));
            }

            if (! is_string($entry['locator'] ?? null) || trim($entry['locator']) === '') {
                $fail("bibliography.$i.locator is missing");
            }
        }

        foreach ((array) ($pattern['related'] ?? []) as $i => $related) {
            if (! is_string($related) || preg_match(PatternLibrary::SLUG, $related) !== 1) {
                $fail("related.$i is not a well-formed slug");
            } elseif ($related === $slug) {
                $fail("related.$i points at the page itself");
            }
        }

        foreach (['aka', 'body', 'unverified'] as $key) {
            foreach ((array) ($pattern[$key] ?? []) as $i => $item) {
                if (! is_string($item) || trim($item) === '') {
                    $fail("$key.$i must be a non-empty string");
                }
            }
        }
    }

    expect($problems)->toBe([]);
});

test('no pattern file carries placeholder text', function () {
    $problems = [];

    foreach (patternLibrary()->all() as $slug => $pattern) {
        foreach (patternStrings($pattern) as $path => $text) {
            if (preg_match('/\bTODO\b|\bFIXME\b|\[pun slot\]|\b[Ll]orem\b|\bLOREM\b/', $text, $match) === 1) {
                $problems[] = "$slug: $path contains \"{$match[0]}\"";
            }
        }
    }

    expect($problems)->toBe([]);
});

test('every quoted fragment in prose is under fifteen words', function () {
    // Copy rule 5: a quote from a source is in quotation marks and under 15
    // words. A quotation is not tied to its source in the data, so this checks
    // length only; "one quote per source per page" is a review step.
    $problems = [];

    foreach (patternLibrary()->all() as $slug => $pattern) {
        foreach (patternProse($pattern) as $path => $text) {
            $text = preg_replace('/`[^`\n]*`/', ' ', $text);

            preg_match_all('/"([^"]+)"|“([^”]+)”/u', $text, $matches, PREG_SET_ORDER);

            foreach ($matches as $match) {
                $quote = trim($match[2] ?? '') !== '' ? $match[2] : $match[1];
                $words = count(preg_split('/\s+/', trim($quote), -1, PREG_SPLIT_NO_EMPTY));

                if ($words >= 15) {
                    $problems[] = "$slug: $path quotes $words words: \"".Str::limit($quote, 60).'"';
                }
            }
        }
    }

    expect($problems)->toBe([]);
});

test('the talks registry is well formed', function () {
    $talks = patternLibrary()->talks();

    expect($talks)->not->toBeEmpty();

    foreach ($talks as $key => $talk) {
        expect($key)->toMatch(PatternLibrary::SLUG);
        expect($talk)->toHaveKeys(['title', 'venue', 'url', 'basis']);
        expect($talk['title'])->toBeString()->not->toBe('');
        expect($talk['basis'])->toBeString()->not->toBe('');
    }

    // The NativePHP talk stores a route name; the loader resolves it.
    $raw = require resource_path('patterns/_talks.php');

    expect($raw['nativephp-patterns']['url'])->toBeNull();
    expect($talks['nativephp-patterns']['url'])->toBe(route('talks.nativephp-patterns'));
});

test('every source is well formed and every source with a url has a fetched date', function () {
    $problems = [];
    $seen = [];

    foreach (glob(resource_path('patterns/_sources/*.php')) as $file) {
        foreach (require $file as $id => $source) {
            $where = basename($file).' '.$id;

            if (preg_match('/^S[1-9]\d*$/', (string) $id) !== 1) {
                $problems[] = "$where: id is not S followed by a number";
            }

            if (isset($seen[$id])) {
                $problems[] = "$where: id already defined in ".$seen[$id];
            }

            $seen[$id] = basename($file);

            if (! is_string($source['title'] ?? null) || trim($source['title']) === '') {
                $problems[] = "$where: title is missing";
            }

            foreach (['url', 'fetched', 'note'] as $key) {
                if (! array_key_exists($key, $source)) {
                    $problems[] = "$where: key $key is missing";
                }
            }

            $url = $source['url'] ?? null;
            $fetched = $source['fetched'] ?? null;

            if ($url !== null && preg_match('#^https://\S+$#', (string) $url) !== 1) {
                $problems[] = "$where: url is not an https url";
            }

            if ($url !== null && $fetched === null) {
                $problems[] = "$where: has a url but no fetched date";
            }

            if ($fetched !== null && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $fetched) !== 1) {
                $problems[] = "$where: fetched is not YYYY-MM-DD";
            }
        }
    }

    expect($problems)->toBe([]);
    expect(array_keys(patternLibrary()->sources()))->toContain('S1', 'S16');
});

test('the home page and the nativephp talk page link to the pattern index', function () {
    $link = 'href="'.route('patterns.index').'"';

    // The home route reads the research library; the view alone needs no database.
    expect(view('home', ['talksLoved' => collect()])->render())->toContain($link);

    $this->get('/talks/nativephp-patterns')->assertOk()->assertSee($link, false);
});

test('the pattern pages start no session and set no cookie', function () {
    foreach (['/patterns', '/patterns/strategy'] as $uri) {
        $response = $this->get($uri)->assertOk();

        expect($response->headers->getCookies())->toBe([]);
    }
});
