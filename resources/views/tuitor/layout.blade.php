{{-- The tuitor pages' document shell, copied from resources/views/rusty/inertia/*.blade.php.
     Port to <x-chassis.*> with the pattern and rusty pages when ui-audit-fixes lands.
     Unlisted until Mary approves: noindex, and nothing on the site links here. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />

    @php
        // Built from config('app.url'), like the sitemap, so a forged Host header can't change it.
        $canonical = rtrim((string) config('app.url'), '/').'/'.ltrim(request()->path(), '/');
    @endphp
    <title>@yield('title') — mary.win</title>
    <meta name="description" content="@yield('description')" />
    <meta name="robots" content="noindex, nofollow" />

    <link rel="canonical" href="{{ $canonical }}" />
    <meta property="og:type" content="@yield('og_type', 'article')" />
    <meta property="og:site_name" content="mary.win" />
    <meta property="og:title" content="@yield('title')" />
    <meta property="og:description" content="@yield('description')" />
    <meta property="og:url" content="{{ $canonical }}" />
    <meta name="twitter:card" content="summary" />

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

    {{-- Page-local tt- rules built from winrar tokens only: no new colour, no new font. --}}
    <style>
        .tt-n { font-size: var(--text-caption-size); color: var(--muted); }
        .wr-hero__lede a, .tt-prose a, .tt-note a { text-decoration: underline; text-decoration-thickness: 1px; text-underline-offset: 3px; }
        .wr-hero__lede code { font-family: var(--font-mono); font-size: 0.95em; background: var(--plate-2); border: 1px solid var(--hair); padding: 1px 5px; overflow-wrap: anywhere; }
        .tt-title { font-size: clamp(38px, 6.5vw, 72px); }
        .tt-section { padding-top: 22px; padding-bottom: 28px; }
        .tt-section:last-of-type { padding-bottom: 80px; }
        .tt-prose { max-width: min(76ch, 100%); font-size: 14px; line-height: var(--leading-body); color: var(--soft); }
        .tt-prose p, .tt-prose ul, .tt-prose ol { margin: 0 0 18px; }
        .tt-prose li { margin: 0 0 6px; }
        .tt-prose strong { font-weight: 600; color: var(--ink); }
        .tt-prose h2 { font-family: var(--font-display); font-weight: 900; color: var(--ink); font-size: clamp(24px, 4vw, 30px); line-height: 1.1; margin: 44px 0 18px; }
        .tt-prose h3 { font-family: var(--font-display); font-weight: 700; color: var(--ink); font-size: 21px; line-height: 1.2; margin: 30px 0 14px; }
        .tt-prose code, .tt-table code, .tt-note code, .tt-goal code { font-family: var(--font-mono); font-size: 0.95em; background: var(--plate-2); border: 1px solid var(--hair); padding: 1px 5px; overflow-wrap: anywhere; }
        .tt-prose pre { background: var(--plate); color: var(--ink); border: 1px solid var(--line); box-shadow: var(--shadow-card); padding: 16px 18px; margin: 0 0 22px; white-space: pre-wrap; overflow-wrap: anywhere; font-size: 13px; line-height: 1.65; tab-size: 4; }
        .tt-prose pre code { background: none; border: 0; padding: 0; font-size: inherit; overflow-wrap: anywhere; white-space: pre-wrap; }
        .tt-scroll { overflow-x: auto; margin: 0 0 22px; max-width: min(76ch, 100%); }
        .tt-table { border-collapse: collapse; width: 100%; font-size: 13px; color: var(--soft); }
        .tt-table th, .tt-table td { text-align: left; vertical-align: top; padding: 9px 14px 9px 0; border-bottom: 1px solid var(--hair); }
        .tt-table td:first-child code { white-space: nowrap; overflow-wrap: normal; }
        .tt-table th { color: var(--ink); font-weight: 600; border-bottom-color: var(--line); }
        .tt-note { font-size: 12px; line-height: 2; color: var(--muted); max-width: min(76ch, 100%); margin: 0 0 18px; }
        .tt-status { max-width: min(76ch, 100%); margin: 0 0 22px; }
        .tt-status ul { margin: 8px 0 0; padding-left: 18px; }
        .tt-status code { font-family: var(--font-mono); font-size: 0.95em; overflow-wrap: anywhere; }
        .tt-goal { display: block; color: var(--muted); font-size: 12px; line-height: 1.7; margin-top: 4px; }
        .tt-lesson { gap: 16px; }
        .tt-status--draft { margin-bottom: 40px; }
        .tt-pager { display: flex; flex-wrap: wrap; gap: 12px; justify-content: space-between; margin-top: 34px; }
        .wr-row { flex-wrap: wrap; }
        .tt-features { list-style: none; margin: 0; padding: 0; gap: 30px 40px; }
        .tt-feature { border-top: 1px solid var(--line); padding-top: 16px; }
        .tt-feature h3 { font-family: var(--font-display); font-weight: 900; color: var(--ink); font-size: var(--display-sm); line-height: 1.2; margin: 0 0 10px; }
        .tt-feature p { font-size: 13px; line-height: var(--leading-body); color: var(--soft); margin: 0; }
        .tt-feature code, .tt-steps code { font-family: var(--font-mono); font-size: 0.95em; background: var(--plate-2); border: 1px solid var(--hair); padding: 1px 5px; overflow-wrap: anywhere; }
        .tt-steps { list-style: none; margin: 0; padding: 0; display: grid; gap: 22px; max-width: min(76ch, 100%); }
        .tt-steps li { display: grid; grid-template-columns: 3ch 1fr; gap: 14px; font-size: 14px; line-height: var(--leading-body); color: var(--soft); }
        .tt-steps strong { color: var(--ink); font-weight: 600; }
        .tt-steps .tt-n { font-size: 13px; padding-top: 2px; color: var(--accent-2); font-weight: 600; }
        .tt-term { max-width: min(86ch, 100%); }
        .tt-term pre { background: var(--plate); color: var(--soft); border: 1px solid var(--line); box-shadow: var(--shadow-card); padding: 16px 18px; margin: 0 0 12px; white-space: pre-wrap; overflow-wrap: anywhere; font-size: 12.5px; line-height: 1.65; }
        .tt-term .tt-cmd { color: var(--ink); font-weight: 600; }
        .tt-term .tt-omit { color: var(--muted); font-style: italic; }
        .tt-slot { color: var(--muted); font-style: italic; }
        @media (max-width: 480px) { .tt-title { font-size: clamp(32px, 10.5vw, 44px); } .tt-prose { font-size: 13.5px; } }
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
                        <a href="{{ route('home') }}#games">GAMES</a>
                        <a href="{{ route('home') }}#me">ME</a>
                    </nav>
                    <button type="button" class="wr-toggle" data-theme-toggle>☾ LIGHTS OFF</button>
                </div>
            </div>
        </header>

        <main id="main">
            @yield('main')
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
