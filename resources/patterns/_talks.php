<?php

/*
| The talks registry for the pattern pages. A pattern's `talks[].talk` must
| be one of these keys.
|
|   url    a public link, or null when there is none
|   route  a route name on this site, resolved to a url by PatternLibrary::talks()
|   basis  what was read when the pattern pages were written (2026-11-29).
|          A talk read at title level only is cited as `basis => 'title-only'`
|          on the pattern, and the page says so.
*/

return [
    'laracon-us-25' => [
        'title' => 'design patterns in laravel',
        'venue' => 'Laracon US 2025',
        'url' => 'https://www.youtube.com/watch?v=w7jKcbVcI54',
        'basis' => 'patterns.json and the talk transcripts',
    ],
    'laracon-au-25' => [
        'title' => 'auth factories in laravel',
        'venue' => 'Laracon AU 2025',
        'url' => 'https://www.youtube.com/watch?v=KroiagwnV0s',
        'basis' => 'title and demo repo only; the recording was not read',
    ],
    'bsides-nepa-25' => [
        'title' => 'who watches the watchers?',
        'venue' => 'BSidesNEPA 2025',
        'url' => null,
        'basis' => 'title only; not read',
    ],
    'wire-live-25' => [
        'title' => 'the observer pattern',
        'venue' => 'wire:live 2025',
        'url' => 'https://www.youtube.com/watch?v=Rc4Q1D0uWAg',
        'basis' => 'title only; the recording was not read',
    ],
    'laracon-us-26' => [
        'title' => 'cleverness is a loan',
        'venue' => 'Laracon US 2026',
        'url' => 'https://clever.mary.win',
        'basis' => 'the pricing sheet and research notes',
    ],
    'nativephp-patterns' => [
        'title' => 'design patterns in nativephp',
        'venue' => 'talk page on this site',
        'url' => null,
        'route' => 'talks.nativephp-patterns',
        'basis' => 'the talk page and its docs claims',
    ],
    'rust-twelve' => [
        'title' => '12 rust patterns, one task',
        'venue' => 'Rust series video (script DRAFT-C, not yet published)',
        'url' => null,
        'basis' => 'the full script',
    ],
];
