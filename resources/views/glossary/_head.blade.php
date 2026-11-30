{{-- The <head> for the glossary and bibliography pages, in the shape the talk
     page uses. Unlisted for now: noindex, and no nav or sitemap entry. --}}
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

    {{-- Glossary composition: winrar tokens only, no new colour, no new font. --}}
    <style>
        .gl-title { font-size: clamp(38px, 6.5vw, 72px); }
        .wr-hero__lede a, .gl a { text-decoration: underline; text-decoration-thickness: 1px; text-underline-offset: 3px; }
        .gl { max-width: min(80ch, 100%); overflow-wrap: anywhere; }
        .gl-filters { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 14px; }
        :where(.gl-filters, .gl-letters, .gl-list) { list-style: none; padding-left: 0; }
        .gl-letters { display: flex; flex-wrap: wrap; gap: 4px 12px; margin: 0 0 26px; font-size: 12px; }
        .gl-tag { display: inline-block; font-size: var(--text-label-size); letter-spacing: var(--text-label-tracking); text-transform: uppercase; color: var(--ink); background: var(--plate-2); border: 1px solid var(--hair); padding: 1px 7px; margin-left: 6px; vertical-align: middle; white-space: nowrap; }
        .gl-term { scroll-margin-top: 90px; padding: 24px 0; border-bottom: 1px solid var(--hair); }
        .gl-term:target { border-left: 3px solid var(--accent); padding-left: 16px; }
        .gl-term h2 { font-size: clamp(22px, 3.6vw, 28px); line-height: 1.15; margin: 0 0 10px; }
        .gl-term h2 .gl-tag { font-family: var(--font-mono); font-weight: 500; }
        .gl-summary { font-size: 13px; color: var(--muted); margin: 0 0 12px; }
        .gl-body { font-size: 14px; line-height: var(--leading-body); color: var(--soft); margin: 0 0 12px; }
        .gl-term dl { margin: 0 0 12px; display: grid; grid-template-columns: 10ch 1fr; gap: 8px 16px; font-size: 13px; line-height: 1.7; color: var(--soft); }
        .gl-term dt { font-size: var(--text-caption-size); letter-spacing: 0.08em; text-transform: uppercase; color: var(--muted); padding-top: 2px; }
        .gl-term dd { margin: 0; }
        .gl code { font-family: var(--font-mono); font-size: 0.95em; background: var(--plate-2); border: 1px solid var(--hair); padding: 1px 5px; overflow-wrap: anywhere; }
        .gl-meta { font-size: 12px; line-height: 1.9; color: var(--muted); margin: 0; }
        .gl-list li { padding: 14px 0; border-bottom: 1px solid var(--hair); font-size: 13px; line-height: 1.8; color: var(--soft); scroll-margin-top: 90px; }
        .gl-list li:target { border-left: 3px solid var(--accent); padding-left: 16px; }
        .gl-back { position: fixed; left: 16px; bottom: 16px; z-index: 5; box-shadow: var(--shadow-card); }
        .gl-back[hidden] { display: none; }
        @media (max-width: 480px) { .gl-title { font-size: clamp(32px, 10.5vw, 44px); } .gl-term dl { grid-template-columns: 1fr; gap: 2px 0; } .gl-term dd { margin-bottom: 8px; } }
    </style>
</head>
