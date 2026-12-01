@php
    use App\Patterns\Prose;

    $count = collect($families)->sum(fn ($family) => count($family['patterns']));
    $description = 'An index of the design patterns Mary Perry’s talks address — one page each, with the talks that meet it, an example in existing code, and a bibliography.';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <title>Patterns — mary.win</title>
    <meta name="description" content="{{ $description }}" />

    <link rel="canonical" href="{{ route('patterns.index') }}" />
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="mary.win" />
    <meta property="og:title" content="Patterns — mary.win" />
    <meta property="og:description" content="{{ $description }}" />
    <meta property="og:url" content="{{ route('patterns.index') }}" />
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
                    <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>INDEX — DESIGN PATTERNS</p>
                    <h1 class="wr-display wr-hero__title pp-title">Patterns,<br><span class="wr-grad">filed by name.</span></h1>
                    <p class="wr-hero__lede pp-lede">One page for each design pattern my talks address. Each page says
                        where the talks meet the pattern, shows it in existing code, and lists its sources.</p>
                </div>
            </section>

            {{-- ============ THE CATALOG ============ --}}
            <section class="wr-wrap pp-section" style="padding-top: 22px;">
                <h2 class="wr-display wr-display--h2 pp-h2">The <span class="wr-em">catalog.</span></h2>

                <div class="wr-plate pp-catalog" style="margin-bottom: 22px;">
                    <div class="wr-plate__head">
                        <span class="wr-label">BY FAMILY — {{ $count }} {{ Str::plural('PATTERN', $count) }}</span>
                        <span class="wr-plate__bar" aria-hidden="true"></span>
                    </div>
                    <div class="wr-plate__body">
                        @forelse ($families as $family)
                            <div class="pp-family">
                                <h3 class="wr-label">{{ $family['label'] }}</h3>
                                <ul class="pp-plain">
                                    @foreach ($family['patterns'] as $slug => $pattern)
                                        @php
                                            $talkTitles = collect($pattern['talks'] ?? [])
                                                ->map(fn ($entry) => is_array($entry) ? ($entry['talk'] ?? null) : null)
                                                ->filter()
                                                ->unique()
                                                ->map(fn ($key) => $talks[$key]['title'] ?? $key)
                                                ->implode(' · ');
                                        @endphp
                                        <li class="wr-row">
                                            <a href="{{ route('patterns.show', $slug) }}"
                                                class="wr-row__name">{{ $pattern['name'] ?? $slug }}</a>
                                            <span class="wr-leader" aria-hidden="true"></span>
                                            <span class="wr-row__status">{{ $pattern['lineage'] ?? '' }}</span>
                                            @if ($talkTitles !== '')
                                                <span class="pp-row__sub">talks: {{ $talkTitles }}</span>
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @empty
                            <p class="pp-text">no patterns filed yet.</p>
                        @endforelse
                    </div>
                </div>

                @if ($byTalk)
                    <div class="wr-plate pp-catalog">
                        <div class="wr-plate__head">
                            <span class="wr-label">BY TALK — THE SAME PATTERNS</span>
                            <span class="wr-plate__bar wr-plate__bar--sm" aria-hidden="true"></span>
                        </div>
                        <div class="wr-plate__body">
                            @foreach ($byTalk as $group)
                                <div class="pp-family">
                                    <h3 class="wr-label">
                                        @if (! empty($group['talk']['url']))
                                            <a href="{{ $group['talk']['url'] }}" rel="noopener">{{ $group['talk']['title'] ?? '' }}</a>
                                        @else
                                            {{ $group['talk']['title'] ?? '' }}
                                        @endif
                                        @if (! empty($group['talk']['venue']))
                                            <span class="np-lineage" style="text-transform: none; letter-spacing: 0; font-weight: 400;"> — {{ $group['talk']['venue'] }}</span>
                                        @endif
                                    </h3>
                                    <ol class="pp-plain">
                                        @foreach ($group['patterns'] as $row)
                                            <li class="wr-row">
                                                <a href="{{ route('patterns.show', $row['slug']) }}"
                                                    class="wr-row__name">{{ $row['name'] }}</a>
                                                <span class="wr-leader" aria-hidden="true"></span>
                                                <span class="wr-row__status">{{ $row['where'] }}</span>
                                            </li>
                                        @endforeach
                                    </ol>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </section>

            {{-- ============ BIBLIOGRAPHY ============ --}}
            @if ($cited)
                <section class="wr-wrap pp-section">
                    <h2 class="wr-display wr-display--h2 pp-h2">The <span class="wr-em">bibliography.</span></h2>
                    <p class="np-note">Every source cited by any pattern page. Each page gives its own locator
                        (chapter, file and line) beside the entry. A source marked <span
                            class="np-tag np-tag--interp">name-only</span> is cited by name; it has no link that
                        could be fetched.</p>
                    <div class="wr-plate">
                        <div class="wr-plate__head">
                            <span class="wr-label">SOURCES — {{ count($cited) }} CITED</span>
                            <span class="wr-plate__bar wr-plate__bar--sm" aria-hidden="true"></span>
                        </div>
                        <ol class="np-sources wr-plate__body">
                            @foreach ($cited as $id => $source)
                                <li class="wr-row pp-source" id="{{ $id }}">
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
                                </li>
                            @endforeach
                        </ol>
                    </div>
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
