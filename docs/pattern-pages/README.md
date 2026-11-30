# Pattern pages

`/patterns` is an index of the design patterns Mary's talks address. `/patterns/{slug}` is one pattern. Both are read from plain PHP files under `resources/patterns/`. There is no database table and no admin screen.

## Files

| Path | What it is |
|---|---|
| `resources/patterns/{slug}.php` | One pattern. The file name is the slug and the URL. |
| `resources/patterns/_talks.php` | The talks registry. |
| `resources/patterns/_sources/{group}.php` | Source ledgers, keyed by S id. |
| `app/Patterns/PatternLibrary.php` | Read-only loader: `all()`, `find()`, `sources()`, `talks()`, plus `byFamily()`, `byTalk()` and `citedSources()` for the index. |
| `app/Patterns/Prose.php` | Escapes a prose field, then turns `` `backticks` `` into `<code>`. |
| `resources/views/patterns/index.blade.php` | The index. |
| `resources/views/patterns/show.blade.php` | One pattern. |
| `resources/views/patterns/partials/styles.blade.php` | The page-local `<style>` both views include. |
| `resources/views/patterns/figures/{slug}.blade.php` | Optional figure. The show view includes it when it exists. |
| `tests/Feature/PatternPagesTest.php` | Route tests and the contract tests. |
| `docs/pattern-pages/ledger-{group}.md` | One line per new source, in the vault ledger's format. |

A file whose name starts with `_` is never a pattern. A slug must match `^[a-z0-9-]+$`; the loader checks that before it builds a path, and the route carries the same constraint.

## The data contract

A pattern file returns one array. Every key below is required by the contract test. The show view itself tolerates a missing key (the section is left out), so a half-written file does not take the page down.

```php
return [
    'slug' => 'strategy',                 // must equal the file name
    'name' => 'Strategy',
    'family' => 'behavioral',             // creational | structural | behavioral | architectural | concurrency | rust-idiom | enterprise
    'lineage' => 'Gang of Four, behavioral',
    'aka' => ['Policy'],                  // may be empty
    'lede' => 'One sentence.',
    'scope' => 'One paragraph.',
    'scene' => 'One paragraph.',
    'body' => ['Paragraph…', 'Paragraph…'],
    'talks' => [
        ['talk' => 'laracon-us-25', 'where' => 'pattern 7 of 9', 'said' => '…', 'basis' => 'read'],   // basis: read | title-only
    ],
    'examples' => [
        [
            'caption' => 'The session store holds one handler',
            'origin' => 'laravel',        // laravel | nativephp | rust | own | book
            'class' => 'source-derived',  // source-derived | documented | executed | conceptual
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Session/Store.php L85–91',
            'language' => 'php',
            'code' => "…\n",              // ≤ 14 lines, or null
            'walkthrough' => '…',
            'source' => 'S2',
        ],
    ],
    'turn' => 'One paragraph.',
    'testing' => 'One paragraph.',
    'tldr' => 'One or two sentences.',
    'related' => ['command', 'composition-root'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Strategy, Intent'],
    ],
    'unverified' => ['Plain statements of what was not checked.'],   // may be empty
];
```

How the fields are rendered:

- Every value is escaped. In prose fields (`lede`, `scope`, `scene`, `body`, `talks[].said`, `examples[].caption`, `examples[].walkthrough`, `turn`, `testing`, `tldr`, `unverified`) a pair of backticks becomes `<code>` after escaping. No other markup is available; HTML written into a field is shown as text.
- `scope`, `scene`, `turn`, `testing`, `tldr` and `walkthrough` may be one string or a list of strings. A blank line inside a string starts a new paragraph.
- `code` is printed as it is, in a `<pre><code>` that scrolls sideways. Trailing newlines are trimmed; indentation is kept.
- `talks[].basis => 'title-only'` prints a visible `TITLE ONLY` tag beside the talk.
- `related` slugs with no file are skipped, so a page may point at a pattern that has not been written yet.
- The bibliography prints the S id, the source title (linked when the source has a url), `fetched {date}` or `name-only`, and the per-page `locator`. A source cited by an example but absent from `bibliography` is appended, so the example's `source S#` link always has a target.
- On the index, a talk's patterns are ordered by the first number in `where` (`pattern 7 of 9`, `chapter 06`, `#04`). Entries with no number come last, by name.

What the contract test checks (`every pattern file satisfies the data contract` and the tests after it): required keys; `slug` equals the file name; `family`, `origin`, `class` and `basis` are from the lists above; `talks[].talk` is a registry key; every `examples[].source` and `bibliography[].source` exists in the merged sources; `related` slugs are well formed and do not point at the page itself; `code` is at most 14 lines; no `TODO`, `FIXME`, `[pun slot]` or `lorem` anywhere in the file; no double-quoted fragment in prose runs to 15 words or more.

What it cannot check: that a quotation is exact, that there is at most one quotation per source per page, that a code excerpt matches the file at the pinned ref, and the voice rules. Those are review steps.

## Adding a pattern

1. Create `resources/patterns/{slug}.php` from the shape above.
2. Cite talks by registry key. If the talk is new, add it to `_talks.php` first.
3. Cite sources by S id. If the source is new, add it to a ledger (next section).
4. Run `./vendor/bin/pest tests/Feature/PatternPagesTest.php`. The tests iterate over every file present; nothing else needs registering. The index, the by-talk list and the combined bibliography pick the page up on the next request.
5. Optional: add `resources/views/patterns/figures/{slug}.blade.php`. It is included inside its own `<section class="wr-wrap pp-section">` between the body and the talks section and receives `$pattern` and `$slug`. Start its headings at `h2` or use none.

## Talks

`_talks.php` returns `key => ['title', 'venue', 'url', 'basis']`. `url` is null when there is no public link. A talk that lives on this site stores `'route' => 'route.name'` with `'url' => null`; `PatternLibrary::talks()` resolves the route. `basis` records what was read when the pages were written.

## Sources and ledgers

Each file in `_sources/` returns `['S17' => ['title' => …, 'url' => …|null, 'fetched' => 'YYYY-MM-DD'|null, 'note' => …], …]`. `PatternLibrary::sources()` merges every file and sorts by id.

- `base.php` holds S1–S16, copied from the vault ledger (`rust-courses/citations-ledger.md`). `note` is that ledger's "Supports:" text.
- Id ranges: group A S17–S39, group B S40–S59, group C S60–S89, figures S90–S99. Reuse an existing id for an existing source.
- An id may be defined in one file only. The test fails on a duplicate.
- A source with a `url` must have a `fetched` date: the day the page was opened. A source whose link could not be fetched is name-only (`url => null`) and the pages print `name-only`. S1 keeps its ledger date although it has no link; the date is the day the book was read.
- `note` is not printed on any page.
- Each group also keeps `docs/pattern-pages/ledger-{group}.md`, one line per new source: `- [S17] title. url — FETCHED date. Supports: …`.

## Styles

Both views include `patterns.partials.styles`. It holds the `np-` rules copied from `resources/views/talks/nativephp-patterns.blade.php` (tags, sources list, note, footnote, lineage) and the `pp-` rules written for these pages. It uses winrar tokens only. `resources/css/winrar.css` was not changed, so no asset build is needed.

## Pre-chassis shell: port when `ui-audit-fixes` lands

`prod` has no chassis components, so `index.blade.php` and `show.blade.php` each carry the inline document shell copied from `resources/views/talks/loved.blade.php`: the `<head>` (fonts, theme-boot script, `@vite`), the masthead, the footer and the theme-toggle script. When the `ui-audit-fixes` branch lands, port both views to `<x-chassis.*>` and delete the copied shell. The `<main>` contents, the styles partial and the tests do not depend on the shell, apart from the meta assertions (canonical, `og:*`, `twitter:card`, no `csrf-token`), which the chassis must keep satisfying.
