<footer class="wr-footer">
    <div class="wr-wrap wr-footer__bar">
        <span>MARY.WIN — SEASON {{ now()->year }}</span>
        <span>FINAL SCORE: MARY 42 · DOUBT 0</span>
    </div>
    <div class="wr-rainbow" aria-hidden="true"></div>
</footer>

{{-- Back returns to the page the reader came from. It only shows when that
     page was on this site, because history.back() would otherwise leave it. --}}
<a href="{{ route('home') }}" class="wr-btn wr-btn--quiet gl-back" data-back hidden><span aria-hidden="true">← </span>Back</a>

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

        var back = document.querySelector('[data-back]');
        var cameFromHere = document.referrer.indexOf(location.origin + '/') === 0;
        if (back && cameFromHere && history.length > 1) {
            back.hidden = false;
            back.addEventListener('click', function (e) { e.preventDefault(); history.back(); });
        }
    })();
</script>
