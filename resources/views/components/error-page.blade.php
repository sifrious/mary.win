{{--
    Branded error page shell, shared by resources/views/errors/*.

    Deliberately dependency-light: these views render while the session, the
    database or the router may be the thing that failed. No auth(), no
    Livewire, no csrf_token(), no route() — the home link is a hardcoded "/".
    The only external read is the Vite manifest, same as every public page.

    Props:
      code   — the HTTP status, e.g. 404
      title  — the <title> text, lowercase
      entry  — the dictionary-entry line above the heading (rendered uppercase)
      lede   — the one-sentence lowercase explanation
    Slot:     the display heading
--}}
@props(['code', 'title', 'entry', 'lede'])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex" />

    <title>{{ $code }} — {{ $title }} — mary.win</title>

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
</head>

<body>
    <div class="wr">
        <header class="wr-header">
            <div class="wr-rainbow" aria-hidden="true"></div>
            <div class="wr-header__bar">
                <a href="/" class="wr-wordmark" style="text-decoration:none;">MARY.WIN</a>
                <div class="wr-header__right">
                    <button type="button" class="wr-toggle" data-theme-toggle>☾ LIGHTS OFF</button>
                </div>
            </div>
        </header>

        <main>
            <section class="wr-hero">
                <div class="wr-hero__aurora" aria-hidden="true"></div>
                <div class="wr-wrap wr-hero__inner">
                    <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>{{ $code }} — <i>n.</i> {{ Str::upper($entry) }}</p>
                    <h1 class="wr-display wr-hero__title">{{ $slot }}</h1>
                    <p class="wr-hero__lede">{{ $lede }}</p>
                    <div class="wr-stamp wr-stamp--hero">ERROR {{ $code }}</div>
                    <div class="wr-hero__actions">
                        <a href="/" class="wr-btn wr-btn--cta">back to mary.win →</a>
                    </div>
                </div>
            </section>
        </main>

        <footer class="wr-footer">
            <div class="wr-wrap wr-footer__bar">
                <span>MARY.WIN — STATUS {{ $code }}</span>
                <span>SCORE KEPT HONESTLY</span>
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
