@php
    use App\Patterns\Prose;

    $name = (string) ($pattern['name'] ?? $slug);
    $lineage = trim((string) ($pattern['lineage'] ?? ''));
    $lede = (string) ($pattern['lede'] ?? '');
    $aka = array_values(array_filter((array) ($pattern['aka'] ?? []), 'is_string'));
    $description = $lede !== '' ? str_replace('`', '', $lede) : $name.' — a design pattern page on mary.win.';

    $talkRows = array_values(array_filter((array) ($pattern['talks'] ?? []), 'is_array'));
    $examples = array_values(array_filter((array) ($pattern['examples'] ?? []), 'is_array'));
    $related = array_values(array_filter(
        (array) ($pattern['related'] ?? []),
        fn ($other) => is_string($other) && $other !== $slug && isset($patterns[$other]),
    ));
    $unverified = Prose::paragraphs($pattern['unverified'] ?? []);

    // The bibliography as written, then any source an example cites that the
    // bibliography left out, so every "source S#" link on the page has a target.
    $bibliography = array_values(array_filter(
        (array) ($pattern['bibliography'] ?? []),
        fn ($entry) => is_array($entry) && is_string($entry['source'] ?? null),
    ));
    $listed = array_column($bibliography, 'source');
    foreach ($examples as $example) {
        $id = $example['source'] ?? null;
        if (is_string($id) && $id !== '' && ! in_array($id, $listed, true)) {
            $bibliography[] = ['source' => $id, 'locator' => $example['locator'] ?? null];
            $listed[] = $id;
        }
    }

    $originLabels = ['laravel' => 'Laravel', 'nativephp' => 'NativePHP', 'rust' => 'Rust', 'own' => 'Mary’s code', 'book' => 'Book'];
    $figure = 'patterns.figures.'.$slug;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <title>{{ $name }} — patterns — mary.win</title>
    <meta name="description" content="{{ $description }}" />

    <link rel="canonical" href="{{ route('patterns.show', $slug) }}" />
    <meta property="og:type" content="article" />
    <meta property="og:site_name" content="mary.win" />
    <meta property="og:title" content="{{ $name }} — patterns — mary.win" />
    <meta property="og:description" content="{{ $description }}" />
    <meta property="og:url" content="{{ route('patterns.show', $slug) }}" />
    <meta name="twitter:card" content="summary" />

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

    {{-- Two families, no exceptions. --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400;0,700;0,900;1,400;1,700;1,900&family=IBM+Plex+Mono:ital,wght@0,400;0,500;0,600;1,400&display=swap"
        rel="stylesheet">

    {{-- Restore theme before first paint so it doesn't flash. --}}
    <script>
        (function () {
            try {
                var t = localStorage.getItem('winrar-theme');
                if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t;
            } catch (e) { }
        })();
    </script>

    @vite(['resources/css/winrar.css'])

    @include('patterns.partials.styles')
</head>

<body>
    <div class="wr">
        {{-- ============ HEADER ============ --}}
        <header class="wr-header">
            <div class="wr-rainbow" aria-hidden="true"></div>
            <div class="wr-header__bar">
                <a href="{{ route('home') }}" class="wr-wordmark" style="text-decoration:none;">MARY.WIN</a>
                <div class="wr-header__right">
                    <nav class="wr-nav" aria-label="Primary">
                        <a href="{{ route('home') }}#talks">TALKS</a>
                        <a href="{{ route('rusty') }}">RUST</a>
                        <a href="{{ route('home') }}#games">GAMES</a>
                        <a href="{{ route('home') }}#me">ME</a>
                    </nav>
                    <button type="button" class="wr-toggle" data-theme-toggle>☾ LIGHTS OFF</button>
                </div>
            </div>
        </header>

        <main>
            {{-- ============ TITLE ============ --}}
            <section class="wr-hero">
                <div class="wr-hero__aurora" aria-hidden="true"></div>
                <div class="wr-wrap wr-hero__inner">
                    <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>PATTERN{{ $lineage !== '' ? ' — '.Str::upper($lineage) : '' }}</p>
                    <h1 class="wr-display wr-hero__title pp-title"><span class="wr-grad">{{ $name }}</span></h1>
                    @if ($lede !== '')
                        <p class="wr-hero__lede pp-lede">{{ Prose::inline($lede) }}</p>
                    @endif
                    @if ($aka)
                        <p class="wr-meta pp-aka">also known as: {{ implode(', ', $aka) }}</p>
                    @endif
                    <div class="wr-hero__actions">
                        <a href="{{ route('patterns.index') }}" class="wr-btn wr-btn--quiet wr-btn--sm">← ALL PATTERNS</a>
                    </div>
                </div>
            </section>

            {{-- ============ SCOPE ============ --}}
            @if ($paragraphs = Prose::paragraphs($pattern['scope'] ?? null))
                <section class="wr-wrap pp-section" style="padding-top: 22px;">
                    <h2 class="wr-display wr-display--h2 pp-h2">Scope.</h2>
                    <div class="pp-prose">
                        @foreach ($paragraphs as $paragraph)
                            <p>{{ Prose::inline($paragraph) }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ============ SCENE ============ --}}
            @if ($paragraphs = Prose::paragraphs($pattern['scene'] ?? null))
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">The <span class="wr-em">scene.</span></h2>
                    <div class="pp-prose pp-scene">
                        @foreach ($paragraphs as $paragraph)
                            <p>{{ Prose::inline($paragraph) }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ============ BODY ============ --}}
            @if ($paragraphs = Prose::paragraphs($pattern['body'] ?? null))
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">The <span class="wr-em">pattern.</span></h2>
                    <div class="pp-prose">
                        @foreach ($paragraphs as $paragraph)
                            <p>{{ Prose::inline($paragraph) }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ============ FIGURE (optional partial, owned by the figures work) ============ --}}
            @if (view()->exists($figure))
                <section class="wr-wrap pp-section">
                    @include($figure, ['pattern' => $pattern, 'slug' => $slug])
                </section>
            @endif

            {{-- ============ TALKS ============ --}}
            @if ($talkRows)
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">Where the talks <span class="wr-em">meet it.</span></h2>
                    <div class="wr-plate">
                        <div class="wr-plate__head">
                            <span class="wr-label">TALKS — {{ count($talkRows) }}</span>
                            <span class="wr-plate__bar wr-plate__bar--sm" aria-hidden="true"></span>
                        </div>
                        <ul class="pp-plain wr-plate__body pp-padded">
                            @foreach ($talkRows as $row)
                                @php
                                    $talk = $talks[$row['talk'] ?? ''] ?? null;
                                    $talkTitle = $talk['title'] ?? ($row['talk'] ?? 'unlisted talk');
                                    $where = collect([$talk['venue'] ?? null, $row['where'] ?? null])->filter()->implode(' · ');
                                @endphp
                                <li class="pp-item">
                                    <h3 class="pp-h3">
                                        @if (! empty($talk['url']))
                                            <a href="{{ $talk['url'] }}" rel="noopener">{{ $talkTitle }}</a>
                                        @else
                                            {{ $talkTitle }}
                                        @endif
                                    </h3>
                                    @if ($where !== '' || ($row['basis'] ?? null) === 'title-only')
                                        <p class="pp-meta">
                                            @if ($where !== '')
                                                <span class="np-lineage">{{ $where }}</span>
                                            @endif
                                            @if (($row['basis'] ?? null) === 'title-only')
                                                <span class="np-tag np-tag--interp">TITLE ONLY</span>
                                            @endif
                                        </p>
                                    @endif
                                    @if (! empty($row['said']))
                                        <p class="pp-text">{{ Prose::inline($row['said']) }}</p>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif

            {{-- ============ EXAMPLES ============ --}}
            @if ($examples)
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">In existing <span class="wr-em">code.</span></h2>
                    <ol class="pp-list">
                        @foreach ($examples as $example)
                            @php
                                $origin = $example['origin'] ?? null;
                                $sourceId = is_string($example['source'] ?? null) ? $example['source'] : null;
                                $code = is_string($example['code'] ?? null) ? rtrim($example['code']) : '';
                            @endphp
                            <li class="wr-plate">
                                <div class="pp-example">
                                    <h3 class="pp-h3">Example {{ $loop->iteration }}. {{ Prose::inline($example['caption'] ?? '') }}</h3>
                                    @if ($origin || ! empty($example['class']) || $sourceId)
                                        <p class="pp-meta">
                                            @if ($origin)
                                                <span class="np-tag np-tag--doc">{{ $originLabels[$origin] ?? $origin }}</span>
                                            @endif
                                            @if (! empty($example['class']))
                                                <span class="np-tag np-tag--interp">{{ $example['class'] }}</span>
                                            @endif
                                            @if ($sourceId)
                                                <a href="#{{ $sourceId }}" class="np-lineage">source {{ $sourceId }}</a>
                                            @endif
                                        </p>
                                    @endif
                                    @if (! empty($example['locator']))
                                        <p class="pp-locator">{{ $example['locator'] }}</p>
                                    @endif
                                    @if ($code !== '')
                                        <pre class="pp-code" tabindex="0" role="region" aria-label="Example {{ $loop->iteration }} code"><code @if (! empty($example['language'])) class="language-{{ $example['language'] }}" @endif>{{ $code }}</code></pre>
                                    @endif
                                    @foreach (Prose::paragraphs($example['walkthrough'] ?? null) as $paragraph)
                                        <p class="pp-text">{{ Prose::inline($paragraph) }}</p>
                                    @endforeach
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            {{-- ============ THE TURN ============ --}}
            @if ($paragraphs = Prose::paragraphs($pattern['turn'] ?? null))
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">The <span class="wr-em">turn.</span></h2>
                    <div class="pp-prose">
                        @foreach ($paragraphs as $paragraph)
                            <p>{{ Prose::inline($paragraph) }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ============ TESTING ============ --}}
            @if ($paragraphs = Prose::paragraphs($pattern['testing'] ?? null))
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">Testing.</h2>
                    <div class="pp-prose">
                        @foreach ($paragraphs as $paragraph)
                            <p>{{ Prose::inline($paragraph) }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ============ TL;DR ============ --}}
            @if ($paragraphs = Prose::paragraphs($pattern['tldr'] ?? null))
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">TL;DR</h2>
                    <div class="pp-prose pp-tldr">
                        @foreach ($paragraphs as $paragraph)
                            <p>{{ Prose::inline($paragraph) }}</p>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- ============ RELATED ============ --}}
            @if ($related)
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">Related <span class="wr-em">patterns.</span></h2>
                    <div class="wr-plate pp-catalog">
                        <ul class="pp-plain wr-plate__body pp-padded">
                            @foreach ($related as $other)
                                <li class="wr-row">
                                    <a href="{{ route('patterns.show', $other) }}"
                                        class="wr-row__name">{{ $patterns[$other]['name'] ?? $other }}</a>
                                    <span class="wr-leader" aria-hidden="true"></span>
                                    <span class="wr-row__status">{{ $patterns[$other]['lineage'] ?? '' }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endif

            {{-- ============ BIBLIOGRAPHY ============ --}}
            @if ($bibliography)
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">Bibliography.</h2>
                    <div class="wr-plate">
                        <div class="wr-plate__head">
                            <span class="wr-label">SOURCES — THIS PAGE</span>
                            <span class="wr-plate__bar wr-plate__bar--sm" aria-hidden="true"></span>
                        </div>
                        <ol class="np-sources wr-plate__body">
                            @foreach ($bibliography as $entry)
                                @php
                                    $id = $entry['source'];
                                    $source = $sources[$id] ?? null;
                                    $first = ! in_array($id, $seen ??= [], true);
                                    $seen[] = $id;
                                @endphp
                                <li class="wr-row pp-source" @if ($first) id="{{ $id }}" @endif>
                                    <span class="np-sources__id">{{ $id }}</span>
                                    @if ($source === null)
                                        <span class="pp-source__title">not in the source ledger</span>
                                    @elseif (! empty($source['url']))
                                        <a href="{{ $source['url'] }}" rel="noopener"
                                            class="wr-row__name pp-source__title">{{ $source['title'] ?? $id }}</a>
                                    @else
                                        <span class="pp-source__title">{{ $source['title'] ?? $id }}</span>
                                    @endif
                                    @if ($source !== null)
                                        <span class="wr-row__status">{{ empty($source['url']) ? 'name-only' : 'fetched '.($source['fetched'] ?? '—') }}</span>
                                    @endif
                                    @if (! empty($entry['locator']))
                                        <span class="pp-row__sub pp-row__sub--indent">{{ $entry['locator'] }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </section>
            @endif

            {{-- ============ NOT VERIFIED ============ --}}
            @if ($unverified)
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">Not <span class="wr-em">verified.</span></h2>
                    <ul class="pp-unverified">
                        @foreach ($unverified as $statement)
                            <li>{{ Prose::inline($statement) }}</li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </main>

        {{-- ============ FOOTER ============ --}}
        <footer class="wr-footer">
            <div class="wr-wrap wr-footer__bar">
                <span>MARY.WIN — SEASON {{ now()->year }}</span>
                <span>FINAL SCORE: MARY 42 · DOUBT 0</span>
            </div>
            <div class="wr-rainbow" aria-hidden="true"></div>
        </footer>
    </div>

    <script>
        (function () {
            var root = document.documentElement;
            var toggle = document.querySelector('[data-theme-toggle]');

            function sync() {
                toggle.textContent = root.dataset.theme === 'dark' ? '☀ LIGHTS ON' : '☾ LIGHTS OFF';
            }

            toggle.addEventListener('click', function () {
                root.dataset.theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
                try { localStorage.setItem('winrar-theme', root.dataset.theme); } catch (e) { }
                sync();
            });

            sync();
        })();
    </script>
</body>

</html>
