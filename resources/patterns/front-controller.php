<?php

return [
    'slug' => 'front-controller',
    'name' => 'Front Controller',
    'family' => 'enterprise',
    'lineage' => 'Patterns of Enterprise Application Architecture, web presentation — not Gang of Four',
    'aka' => [],
    'lede' => 'One object receives every request and decides which handler gets it.',
    'scope' => 'This page covers two front doors: the one a Laravel web request walks through, `public/index.php` into `Illuminate\\Foundation\\Http\\Kernel::handle()`, and the one NativePHP v4 gives a phone screen, `Route::native()`. It leaves out middleware ordering, route caching and the console kernel. The pattern is catalogued in *Patterns of Enterprise Application Architecture*, chapter 14; the Gang of Four book does not list it. It assumes you have written a route file. For what happens to a handler once the door has picked it, see the Command page.',
    'scene' => 'The file `report.php` held that it was where the application began. It opened the session on line 3, checked the login on line 9 and connected to the database on line 14, the same three steps as the forty other files in the directory, each of which held the same belief about itself. It kept its own copy of the login check the way every house on a street keeps its own snow shovel. Then the login rule changed, and the change was made in thirty-nine files.',
    'body' => [
        'Sometimes every page of an application needs the same work done before its own work starts: boot the framework, read the session, report exceptions. Repeating that at the top of each script means each script can drift from the others. Thankfully, there\'s a simpler arrangement. Send every request to one file and let that file choose the handler. Take a look at Example 1, the last five lines of `public/index.php` in a new Laravel application.',
        'Example 2 is where that call lands. `Application::handleRequest()` resolves the HTTP kernel and calls `handle()` on it (`Application.php` L1224–1231), and `handle()` calls the method shown. Neither listing names a controller. The kernel knows how to get a request to the router and how to turn a thrown exception into a response (`Kernel::handle()` L141–149). Which class answers `/reports` is the router\'s business.',
        'Fowler\'s catalog page gives the pattern one line: "A controller that handles all requests for a Web site." It goes on to describe a handler that dispatches to command objects for the behaviour particular to each request. In Laravel the handler is the kernel and the router together.',
        'NativePHP v4 has the same door in a place with no URL bar. Its docs say screens are registered with `Route::native()` and driven by PHP component classes, and Example 3 is the one-line form the SuperNative introduction shows. The talk reads this as Front Controller: a screen renders only because a route asked for it. That name is Mary\'s reading. The docs describe the registration and name no pattern.',
        'If you\'re writing a script that will only ever have one page, I\'d skip all of this. The pattern pays on the day a second page needs the same preamble.',
    ],
    'talks' => [
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 1 of 9',
            'said' => 'The talk opens on it as the familiar one. Its slide shows `Route::native()` lines from the super-native reference app and calls the route the single door, with the component class as the handler: a phone has no URL bar, so the router is the only way in.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'Every web request ends on this call',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/laravel v13.0.0 · public/index.php L16–20',
            'language' => 'php',
            'code' => <<<'CODE'
      a { text-decoration: none; }
      a:hover { text-decoration: underline; }
      h1 { color: #24292e; line-height: 60px; font-size: 48px; font-weight: 300; margin: 0px; }
      p { margin: 20px 0 40px; }
      #s { margin-top: 35px; }
CODE,
            'walkthrough' => '`bootstrap/app.php` returns the configured `Application`. `Request::capture()` builds one request object from the PHP globals, and `handleRequest()` takes it from there. No route and no controller is mentioned in the file.',
            'source' => 'S48',
        ],
        [
            'caption' => 'The kernel sends the request toward the router',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Foundation/Http/Kernel.php L164–176',
            'language' => 'php',
            'code' => <<<'CODE'
    protected function sendRequestThroughRouter($request)
    {
        $this->app->instance('request', $request);

        Request::clearResolvedInstance();

        $this->bootstrap();

        return (new Pipeline($this->app))
            ->send($request)
            ->through($this->app->shouldSkipMiddleware() ? [] : $this->middleware)
            ->then($this->dispatchToRouter());
    }
CODE,
            'walkthrough' => 'The method binds the request into the container, boots the application, then builds a `Pipeline` that carries the request through the global middleware. `dispatchToRouter()` (L195–202) is the last stop: a closure that calls `$this->router->dispatch($request)`. The router picks the handler.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A native screen is registered on a route',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · SuperNative Introduction, "Is the web view still an option?" (code sample); About the New Architecture, "What can you expect?"',
            'language' => 'php',
            'code' => <<<'CODE'
Route::native('/home', WebViewScreen::class);
CODE,
            'walkthrough' => 'The first argument is the path and the second is the component class that renders the screen. In the docs\' sample that class hosts a web view, and the line sits in `routes/mobile.php`. The line is copied from the docs page. It is not from an app that was run for this page.',
            'source' => 'S46',
        ],
    ],
    'turn' => 'So every request goes through one door, and the door is a few lines you never edit. Ask what else is standing in it. `sendRequestThroughRouter()` boots the application and runs the global middleware before any route is matched, so a request for a URL that doesn\'t exist still pays for all of it. Is everything in your global middleware something a 404 should run? Which of those entries did you add, and which arrived with a package?',
    'testing' => 'Register a global middleware that increments a counter before it calls `$next`. Request two routes handled by different controllers and one URL that has no route, then assert the counter reads three. If any request reached its handler without passing through `Kernel::handle()`, the count would be short.',
    'tldr' => 'A front controller is one entry point that does the shared work and hands each request to its handler. Laravel\'s is `public/index.php` and `Kernel::handle()`. NativePHP v4 registers screens through `Route::native()`, which the talk reads as the same pattern.',
    'related' => ['command', 'interpreter', 'inversion-of-control'],
    'bibliography' => [
        [
            'source' => 'S49',
            'locator' => 'Chapter 14, Web Presentation Patterns: Front Controller',
        ],
        [
            'source' => 'S54',
            'locator' => 'Catalog entry (one-line definition; handler and command hierarchy)',
        ],
        [
            'source' => 'S48',
            'locator' => 'public/index.php L1–20',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/Foundation/Http/Kernel.php L137–156, L164–176, L195–202; src/Illuminate/Foundation/Application.php L1224–1231',
        ],
        [
            'source' => 'S45',
            'locator' => '"What can you expect?" (screens registered with Route::native())',
        ],
        [
            'source' => 'S46',
            'locator' => '"Is the web view still an option?" (code sample)',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not written or run.',
        'The talk slide shows `Route::native()` in `routes/web.php` of the super-native app; the docs sample puts it in `routes/mobile.php`. Neither file was opened, so the difference is recorded and not resolved.',
        'The super-native reference app was not opened: GitHub served its README, which says it is not for production, but no file contents. File names and line numbers from that app come from the talk deck only.',
        'The docs code block was reported by the fetch tool in parts; only the `Route::native()` line is reproduced, and the rest of the block was not seen verbatim.',
        'The chapter number for Front Controller in the book comes from Mary\'s chapter notes on it, not from the book text.',
        'The NativePHP docs pages fetched on 2026-11-29 do not use the word beta. The public-beta label comes from the talk page (its own check is dated 2026-07-30), and the current release status of v4 was not confirmed.',
    ],
];
