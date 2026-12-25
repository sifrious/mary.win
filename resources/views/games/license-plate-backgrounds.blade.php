<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <title>license plate backgrounds — mary.win</title>
        @include('seo.meta', ['route' => 'games.license-plates.backgrounds', 'title' => 'license plate backgrounds — mary.win', 'description' => 'Downloadable SVG license plate backgrounds for every U.S. state plus D.C.: original, simplified drawings, not official plate artwork.'])
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        @vite(['resources/css/winrar.css'])
        <style>
            body {
                margin: 0;
                min-height: 100vh;
                background: var(--bg, #16141c);
                color: var(--ink, #f4efe6);
                font-family: var(--font-mono, ui-monospace, monospace);
            }
            .page {
                width: 100%;
                max-width: 1100px;
                margin: 0 auto;
                padding: 1.4rem 1.25rem 3rem;
                display: flex;
                flex-direction: column;
                gap: 1.4rem;
            }
            .head { display: flex; align-items: center; justify-content: space-between; gap: 1rem; flex-wrap: wrap; }
            .mark { font-size: 0.72rem; letter-spacing: 0.24em; color: var(--accent, #e8c547); }
            .nav { display: flex; gap: 1rem; }
            .nav a { font-size: 0.72rem; letter-spacing: 0.1em; color: var(--muted, #b8b0a2); text-decoration: none; }
            .nav a:hover { color: var(--pop, #fff); }
            h1 {
                font-family: var(--font-display, Georgia, serif);
                font-style: italic;
                font-weight: 400;
                font-size: clamp(1.4rem, 4vw, 2rem);
                margin: 0;
            }
            .lead { color: var(--soft, #d5cfc4); max-width: 42rem; line-height: 1.5; }
            .actions { display: flex; gap: 0.8rem; flex-wrap: wrap; }
            .btn {
                font-family: inherit;
                font-size: 0.85rem;
                letter-spacing: 0.08em;
                text-decoration: none;
                color: #241f00;
                background: var(--accent, #e8c547);
                border-radius: 10px;
                padding: 0.55rem 0.9rem;
            }
            .btn--ghost { background: transparent; color: var(--muted, #b8b0a2); border: 1px solid var(--hair, #3a3644); }
            .grid {
                display: grid;
                grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
                gap: 1.1rem;
            }
            .card {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
                text-decoration: none;
                color: inherit;
            }
            /* height:auto wins over the img height attribute so a 1200x600
               SVG does not lay out at ~248x600 and letterbox the gallery. */
            .card__art {
                width: 100%;
                aspect-ratio: 2 / 1;
                overflow: hidden;
                border-radius: 12px;
                box-shadow: 0 8px 20px rgba(0,0,0,0.25);
                background: #d9d4c8;
            }
            .card__art img {
                display: block;
                width: 100%;
                height: auto;
                aspect-ratio: 2 / 1;
            }
            .card span { font-size: 0.75rem; letter-spacing: 0.08em; color: var(--soft, #d5cfc4); }
            .note { font-size: 0.75rem; color: var(--muted, #b8b0a2); line-height: 1.5; max-width: 42rem; }
        </style>
    </head>
    <body>
        <div class="page">
            <header class="head">
                <span class="mark">LICENSE·PLATE·GAME</span>
                <nav class="nav">
                    <a href="{{ route('games.license-plates') }}">← the game</a>
                    <a href="{{ route('home') }}">mary.win</a>
                </nav>
            </header>

            <h1>plate backgrounds</h1>
            <p class="lead">Plain SVG backgrounds for every U.S. state, plus D.C. They’re original, simplified drawings — typical colors and a calm motif, with the center left clear so letters can sit on top. Not official plate artwork.</p>
            <p class="actions">
                <a class="btn" href="{{ route('games.license-plates.backgrounds.zip') }}">download all (zip)</a>
            </p>

            <div class="grid">
                @foreach ($plates as $code => $plate)
                    <a class="card" href="{{ route('games.license-plates.plate', ['code' => strtolower($code)]) }}" download="{{ strtolower($code) }}.svg">
                        <span class="card__art">
                            <img src="{{ route('games.license-plates.plate', ['code' => strtolower($code)]) }}" alt="{{ $plate['name'] }} license plate background" width="1200" height="600">
                        </span>
                        <span>{{ strtolower($code) }} · {{ strtolower($plate['name']) }}</span>
                    </a>
                @endforeach
            </div>

            <p class="note">Each file is a 12×6 SVG named by postal code (pa.svg, and so on). Click a plate to download it.</p>
        </div>
    </body>
</html>
