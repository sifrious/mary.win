{{-- Shell for queued pages: written, unlisted, and waiting their turn.
     Every page using it is noindex and is linked from nowhere on the site.
     Page-local q- rules are built from winrar tokens only: no new colour, no new font. --}}
@props(['title', 'description', 'entry', 'line', 'grad', 'lede'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    <title>{{ $title }} — mary.win</title>
    <meta name="description" content="{{ $description }}" />
    <meta name="robots" content="noindex, nofollow" />

    <link rel="icon" href="/favicon.ico" sizes="any">
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">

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

    <style>
        .q-title { font-size: clamp(38px, 6.5vw, 72px); }
        .wr-hero__lede a, .q-note a, .q-list a { text-decoration: underline; text-decoration-thickness: 1px; text-underline-offset: 3px; }
        .q-section { padding-top: 22px; padding-bottom: 34px; }
        .q-section:last-of-type { padding-bottom: 80px; }
        :where(.q-list) { list-style: none; margin: 0; padding-left: 0; }
        .q-list { display: grid; gap: 0; max-width: min(76ch, 100%); }
        .q-list li { padding: 12px 0; border-bottom: 1px solid var(--hair); font-size: 13px; line-height: 1.7; color: var(--soft); }
        .q-list li:last-child { border-bottom: 0; }
        .q-list strong { font-weight: 600; color: var(--ink); }
        .q-where { display: block; font-size: var(--text-caption-size); letter-spacing: 0.04em; color: var(--muted); margin-top: 3px; overflow-wrap: anywhere; }
        .q-list code, .q-note code { font-family: var(--font-mono); font-size: 0.95em; background: var(--plate-2); border: 1px solid var(--hair); padding: 1px 5px; overflow-wrap: anywhere; }
        .q-pre { max-width: min(76ch, 100%); background: var(--plate); color: var(--ink); border: 1px solid var(--line); box-shadow: var(--shadow-card); padding: 16px 18px; margin: 0 0 22px; white-space: pre-wrap; overflow-wrap: anywhere; font-family: var(--font-mono); font-size: 13px; line-height: 1.65; tab-size: 4; }
        .q-note { font-size: 12px; line-height: 2; color: var(--muted); max-width: min(76ch, 100%); margin: 0 0 18px; }
        .q-slot { border: 1px dashed var(--line); background: var(--plate); padding: 14px 16px; margin: 0 0 14px; max-width: min(76ch, 100%); font-size: 13px; line-height: 1.7; color: var(--soft); }
        .q-slot .wr-label { display: block; margin-bottom: 6px; }
        @media (max-width: 480px) { .q-title { font-size: clamp(32px, 10.5vw, 44px); } }
    </style>
</head>

<body>
    <div class="wr">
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

        <main id="main">
            <section class="wr-hero">
                <div class="wr-hero__aurora" aria-hidden="true"></div>
                <div class="wr-wrap wr-hero__inner">
                    <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>{{ $entry }}</p>
                    <h1 class="wr-display wr-hero__title q-title">{{ $line }}<br><span class="wr-grad">{{ $grad }}</span></h1>
                    <p class="wr-hero__lede">{{ $lede }}</p>
                </div>
            </section>

            {{ $slot }}
        </main>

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
