<?php

return [
    'slug' => 'facade',
    'name' => 'Facade',
    'family' => 'structural',
    'lineage' => 'Gang of Four, structural; the Laravel feature of the same name is documented as a static proxy',
    'aka' => [],
    'lede' => 'One small interface stands in front of a subsystem, so callers learn the front and not the parts.',
    'scope' => <<<'TXT'
This page covers the book's Facade as it appears at the top of a Laravel request, in `Application::handleRequest()` and the HTTP kernel, and then the boundary case: Laravel Facades, which share the name and are described by Laravel's own docs as static proxies. It leaves out real-time facades, facade fakes and the argument about whether to use them. It assumes you have typed `Cache::get()` at least once. The proxy page has the other half of the comparison.
TXT,
    'scene' => <<<'TXT'
The class `Illuminate\Support\Facades\Session` carried the word in its namespace and again in the name of its parent. It declared one method, `getFacadeAccessor()`, and the method returned the string `session`. Everything else arrived through `__callStatic()` on L356 of the parent, which looked up an object and passed the call along with its name and arguments unchanged, as a doorbell passes a press to another room. The docs for the feature, in their introduction, used the words "static proxies".
TXT,
    'body' => [
        <<<'TXT'
A subsystem with six moving parts makes every caller learn six parts, and their order, and what to do when the third one throws. That knowledge then lives in each caller. Thankfully, the book has a pattern for standing one object in front and letting callers talk to it alone. Take a look at Example 1, which is what `public/index.php` in a new Laravel 13 app calls after it requires `bootstrap/app.php`.
TXT,
        <<<'TXT'
The book's Facade gives a subsystem a single, simplified interface over its more general facilities. Example 2 is what the two kernel calls in Example 1 stand in front of.
TXT,
        <<<'TXT'
The 2025 talk used Laravel Facades as its example, after a compiler as the classic one. Here the proposed example is the kernel, and Laravel Facades become the boundary case, for a reason you can read in Example 3: a Laravel Facade forwards one call to one object with the method name unchanged. Nothing is simplified, and no second class is involved. Laravel's documentation says facades serve as static proxies to classes in the container.
TXT,
        <<<'TXT'
If you're naming one in a code review, I'd say Laravel Facade with both words every time, and keep the bare word for a class that hides several others.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 3 of 9, slides 51–59',
            'said' => 'Gives the general pattern in one word, encapsulation, with a compiler\'s single `compile` method as the classic case, then turns to Laravel Facades as access to a service-container binding from anywhere, with real-time facades and static access for testing.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The whole request, from the entry file\'s side',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Foundation/Application.php L1224–1231',
            'language' => 'php',
            'code' => <<<'CODE'
    public function handleRequest(Request $request)
    {
        $kernel = $this->make(HttpKernelContract::class);

        $response = $kernel->handle($request)->send();

        $kernel->terminate($request, $response);
    }
CODE,
            'walkthrough' => 'Three statements. The container makes the HTTP kernel, `handle()` turns the request into a response and `send()` writes it, and `terminate()` runs afterward. This is all the entry file has to know about bootstrapping, middleware, routing and error rendering.',
            'source' => 'S2',
        ],
        [
            'caption' => 'What handle() stands in front of',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Foundation/Http/Kernel.php L164–176 (handle() L137, terminate() L211)',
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
            'walkthrough' => '`handle()` calls this method inside a `try`. It registers the request in the container, clears a cached facade instance, runs the bootstrappers, and builds a `Pipeline` that sends the request through the global middleware and then to the router. If any of it throws, `handle()` catches the `Throwable` on L145, reports it and renders a response. Four collaborators, and the caller in Example 1 saw one method.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The boundary case: a Laravel Facade forwards one call',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Support/Facades/Facade.php L356–365 (getFacadeRoot() L209; Facades/Session.php L86–89)',
            'language' => 'php',
            'code' => <<<'CODE'
    public static function __callStatic($method, $args)
    {
        $instance = static::getFacadeRoot();

        if (! $instance) {
            throw new RuntimeException('A facade root has not been set.');
        }

        return $instance->$method(...$args);
    }
CODE,
            'walkthrough' => '`getFacadeRoot()` resolves the accessor string (`session`, for the `Session` facade) out of the container. The last line calls the method you named, on that object, with your arguments. One caller, one target, same interface: that is the shape the book files under Proxy, and it is the word the docs use.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The home theater',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Head First Design Patterns, Chapter 7, The Adapter and Facade Patterns: "Home Sweet Home Theater" to "Facade Pattern defined"',
            'language' => null,
            'code' => null,
            'walkthrough' => 'The chapter builds a facade over a roomful of home theater components so that watching a movie is one call. It follows the definition with the Principle of Least Knowledge, which is the argument for why the caller should not reach past the front.',
            'source' => 'S25',
        ],
    ],
    'turn' => <<<'TXT'
The kernel reads as a Facade and the page could end on that. But a front this narrow decides, on your behalf, what a caller is allowed to want, and the kernel's answer is a response, always, including when the application has thrown, because the `catch` on L145 turns the failure into one. That is what an HTTP entry file needs. Is it what your queue worker, your test, or your CLI command needs from the same subsystem? When a front hides the parts, who still knows how to reach them, and do they have a second door?
TXT,
    'testing' => <<<'TXT'
For the kernel: register a route whose closure throws, call `$kernel->handle($request)`, and assert you get a response object back and no exception. If `handle()` exposed its subsystem's failures instead of absorbing them, the test would fail with the thrown exception. For the boundary case: bind a double to `session` in the container, call `Session::get('k')`, and assert the double received `get` with `k`, which shows the Laravel Facade forwards and does nothing else.
TXT,
    'tldr' => 'The HTTP kernel is the book\'s Facade: `handle()` and `terminate()` in front of bootstrapping, middleware, routing and error handling. A Laravel Facade is a different thing with the same name, a static call forwarded to one container object, which Laravel\'s docs call a static proxy.',
    'related' => ['proxy', 'front-controller', 'inversion-of-control', 'adapter'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Facade, Intent; Proxy, Related Patterns'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Foundation/Application.php L1224–1231; src/Illuminate/Foundation/Http/Kernel.php L137–156, L164–176, L211; src/Illuminate/Support/Facades/Facade.php L209–212, L356–365; src/Illuminate/Support/Facades/Session.php L79, L86–89'],
        ['source' => 'S3', 'locator' => 'facades.md, Introduction (L16 at the ledger\'s pinned commit); How Facades Work'],
        ['source' => 'S17', 'locator' => 'talk-03-.txt, slides 51–59; patterns.json episode 3'],
        ['source' => 'S25', 'locator' => 'Chapter 7: "Home Sweet Home Theater", "Facade Pattern defined", "The Principle of Least Knowledge"'],
    ],
    'unverified' => [
        'The book\'s Intent was read as the vault\'s term note, which paraphrases it; the book text was not opened in this session.',
        'facades.md was fetched from the 13.x branch head on 2026-11-29 through a text-extraction tool, not at the ledger\'s pinned commit; check the "static proxies" wording on the page before quoting it elsewhere.',
        'That `public/index.php` in laravel/laravel v13.0.0 calls `handleRequest()` comes from the brief\'s checked facts; the file was not re-fetched here.',
        'Neither test under Testing was written or run.',
        'The Head First example was read as vault notes on the book, not the book text.',
    ],
];
