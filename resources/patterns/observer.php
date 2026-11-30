<?php

return [
    'slug' => 'observer',
    'name' => 'Observer',
    'family' => 'behavioral',
    'lineage' => 'Gang of Four, behavioral',
    'aka' => [],
    'lede' => 'An object announces that something happened, and whoever registered an interest is told, without the announcer knowing who they are.',
    'scope' => <<<'TXT'
This page covers the pattern in Laravel's event `Dispatcher`: how `listen()` records an observer, how `dispatch()` notifies them, and the event the HTTP kernel fires on every request. It leaves out Eloquent model observers, which the 2025 talk used and the series rule against database examples sets aside, along with queued listeners, broadcasting and event discovery. It assumes you have written a listener class. The "Event-driven" entry on the Cleverness Is a Loan pricing sheet is summarized under the talks.
TXT,
    'scene' => <<<'TXT'
`Kernel::handle()` announced every request it finished. It dispatched a `RequestHandled` event on L151 whether anyone had asked for one or not, like a kitchen timer going off in an empty house. The askers were kept elsewhere, in `$listeners` on `Illuminate\Events\Dispatcher`, an array that started empty on L65 and that `listen()` appended to without questions. One afternoon it held three for that event. `invokeListeners()` called the first listener, then the second. The second returned `false`. L342 compared, the loop broke, and the third listener, registered and waiting, was not told.
TXT,
    'body' => [
        <<<'TXT'
You finish handling a request and three other things want to know: a logger, a metrics counter, something that warms a cache. Calling each of them from the kernel means the kernel imports all three, and a fourth means editing the kernel again. Thankfully, there's an arrangement where the kernel says one thing, once, and the interested parties sign up on their own. Take a look at Example 1.
TXT,
        <<<'TXT'
In the book a subject keeps a list of its dependents and notifies them when its state changes. Laravel puts the list in one shared object and keys it by event name: the dispatcher holds every list, and a subject such as the kernel only needs the dispatcher. Example 2 is the notifying half, and Example 3 is a subject using it.
TXT,
        <<<'TXT'
The 2025 talk taught the pattern with Eloquent model observers, where a model's static `observe` method attaches a class whose method names match model events. The series note replaces that with the dispatcher because registration and notification sit in one class and the request cycle itself fires the event.
TXT,
        <<<'TXT'
If one thing reacts and it lives in the same module, I'd call it directly and keep the line you can click through. I'd dispatch an event when the reactions belong to other parts of the app, or when their number is still growing.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 9 of 9, slides 123–129',
            'said' => 'Closes the request cycle with it: after a request, state has changed, and a subject needs a way to know about and notify its observers. The example is Eloquent: models attach observers with the static `observe` method, and observer classes carry specifically named methods. The summary slide adds a line about events outlasting state.',
            'basis' => 'read',
        ],
        [
            'talk' => 'wire-live-25',
            'where' => 'whole talk, by its title',
            'said' => 'The recording was not read, and no demo repository for it was found among the materials for this page.',
            'basis' => 'title-only',
        ],
        [
            'talk' => 'bsides-nepa-25',
            'where' => 'whole talk, by its title',
            'said' => 'The talk was not read; it is listed here on its title alone, and there is no recording link or demo repository for it.',
            'basis' => 'title-only',
        ],
        [
            'talk' => 'laracon-us-26',
            'where' => 'pricing sheet, entry "Event-driven"',
            'said' => 'Prices the architecture built from this pattern. The seam: components communicate by producing and consuming events, with dispatch and listener registration as the enabling points, most of it already in Laravel core. It pays when consumers vary or accumulate and can subscribe without touching producers. It charges when the event chain becomes "the only record of control flow".',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'Registering an observer',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Events/Dispatcher.php L147–153 (listen() L131–154; $listeners L65)',
            'language' => 'php',
            'code' => <<<'CODE'
        foreach ((array) $events as $event) {
            if (str_contains($event, '*')) {
                $this->setupWildcardListen($event, $listener);
            } else {
                $this->listeners[$event][] = $listener;
            }
        }
CODE,
            'walkthrough' => '`listen()` accepts one event name or several. A name containing `*` is stored as a wildcard. Any other name gets the listener appended to `$this->listeners` under that name. Nothing about the listener is checked here, and nothing is told to the code that will later dispatch the event.',
            'source' => 'S2',
        ],
        [
            'caption' => 'Notifying them in order',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Events/Dispatcher.php L327–337 (invokeListeners() L321–348; dispatch() L281–311)',
            'language' => 'php',
            'code' => <<<'CODE'
        $responses = [];

        foreach ($this->getListeners($event) as $listener) {
            $response = $listener($event, $payload);

            // If a response is returned from the listener and event halting is enabled
            // we will just return this response, and not call the rest of the event
            // listeners. Otherwise we will add the response on the response list.
            if ($halt && ! is_null($response)) {
                return $response;
            }
CODE,
            'walkthrough' => '`dispatch()` ends by calling `invokeListeners()`, and this is its loop. Each listener for the event is called with the event and its payload, in registration order. With `$halt` set, the first non-null response is returned and the rest are skipped. Five lines below the excerpt, on L342, a listener that returns `false` stops the loop for everyone after it.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A subject that does not know its observers',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Foundation/Http/Kernel.php L151–155 (handle() L137–156)',
            'language' => 'php',
            'code' => <<<'CODE'
        $this->app['events']->dispatch(
            new RequestHandled($request, $response)
        );

        return $response;
CODE,
            'walkthrough' => 'This is the end of `handle()`. The kernel fetches the dispatcher from the container, dispatches a `RequestHandled` object holding the request and the response, and returns the response. It imports the event class and no listener. `terminate()` does the same with a `Terminating` event on L213.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The weather station',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Head First Design Patterns, Chapter 2, The Observer Pattern: "Meet the Observer Pattern" to "Designing the Weather Station"',
            'language' => null,
            'code' => null,
            'walkthrough' => 'A `WeatherData` object tracks measurements and notifies the display elements that depend on them. It is the book-shaped version, where the subject holds its own list. Compare it with Example 3, where the list lives in the dispatcher.',
            'source' => 'S25',
        ],
    ],
    'turn' => <<<'TXT'
The kernel fires its event and returns, and it is true that it knows nothing about its listeners. Neither do you, from where the kernel is. The line that dispatches `RequestHandled` gives no hint of how many listeners will run, in what order, whether one of them will return `false` and silence the rest, or how long the response waits while they work, and the only way to learn any of it is to go and find every call to `listen()` in the application and its packages. Who in your app is listening to what? Is that written down anywhere but in the registrations themselves?
TXT,
    'testing' => <<<'TXT'
In a feature test, call `Event::listen(RequestHandled::class, ...)` with a closure that increments a counter, make one GET request, and assert the counter is one. No kernel code changed, and the kernel still reached your closure; if the kernel called its observers by name, the test would have no way in. A second test pins the order rule: register three listeners, have the second return `false`, and assert the third never ran.
TXT,
    'tldr' => '`listen()` appends a listener to a list keyed by event name; `dispatch()` calls everything on that list in order. The HTTP kernel dispatches `RequestHandled` on every request without importing a single listener.',
    'related' => ['command', 'producer-consumer', 'actors', 'strategy'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Observer, Intent; Participants (Subject)'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Events/Dispatcher.php L65, L131–154, L281–311, L321–348; src/Illuminate/Foundation/Http/Kernel.php L11, L137–156, L211–213'],
        ['source' => 'S17', 'locator' => 'talk-09-.txt, slides 123–129; patterns.json episode 9'],
        ['source' => 'S22', 'locator' => 'PricingSheetContent.php L74–80, entry "Event-driven"'],
        ['source' => 'S25', 'locator' => 'Chapter 2: "Meet the Observer Pattern", "The Observer Pattern defined", "Designing the Weather Station"'],
    ],
    'unverified' => [
        'The wire:live 2025 recording and the BSidesNEPA 2025 talk were not read. Nothing on this page describes what either talk said, and whether either is about this pattern rests on the brief\'s catalog and, for wire:live, its title.',
        'The book\'s Intent and the Subject participant were read as the vault\'s term notes, which paraphrase; the book text was not opened in this session.',
        'Neither test under Testing was written or run.',
        'What the talk says about Eloquent observers is reported from its speaker notes; the Eloquent code was not opened, by the no-database rule.',
        'The Head First example was read as vault notes on the book.',
    ],
];
