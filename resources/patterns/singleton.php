<?php

return [
    'slug' => 'singleton',
    'name' => 'Singleton',
    'family' => 'creational',
    'lineage' => 'Gang of Four, creational',
    'aka' => [],
    'lede' => 'A class keeps one instance of itself and gives every caller the same way to reach it.',
    'scope' => <<<'TXT'
This page covers the two things laravel/framework v13.44.1 means by the word: `Container::getInstance()`, which has the book's shape, and `Container::singleton()`, which is a binding the container resolves once. It leaves out `scoped()`, what Octane does to a shared instance between requests, and Rust's `OnceLock`. It assumes you have called `app()` at least once. For passing the one instance in by hand, go to the composition-root page.
TXT,
    'scene' => <<<'TXT'
The static property `$instance` on `Illuminate\Container\Container` was declared on L35 under a docblock that ended in the words "(if any)". It held that there was one container. `getInstance()`, on L1818, filled the property in a single statement the first time anyone asked and returned the same object every time after that. Ten lines down, `setInstance()` accepted an optional `ContainerContract`, assigned whatever it was given to the same property, and returned it. Called with no argument, it assigned `null`.
TXT,
    'body' => [
        <<<'TXT'
Some objects are only useful if everybody has the same one. The thing that holds your bindings is no help if two halves of a request each own a copy, and threading it through every constructor by hand gets old by the third class. Thankfully, the book's answer is small, and Laravel writes it in one line. Take a look at Example 1.
TXT,
        <<<'TXT'
The book asks for two things: the class keeps its sole instance, and a class-level operation hands it out. `getInstance()` does both. The 2025 talk used this same method, and described the `Application` (which extends `Container`) as the one instance of a run.
TXT,
        <<<'TXT'
You can also meet the word in a service provider, where it means something narrower. Example 2 shows that `singleton()` is `bind()` with the shared flag set. The class being bound does nothing to guard itself; the container keeps the first object it resolves and returns it on later calls, and `new` still works on that class anywhere. Example 3 is that binding in this site's own provider.
TXT,
        <<<'TXT'
If the class is yours, I'd use the binding and leave the static accessor to the framework. The binding writes the lifetime down in one provider, and a test can replace it there.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 1 of 9, slides 22–40',
            'said' => 'Opens the request cycle with it: the `Application` extends `Container`, `getInstance()` returns the unique instance, `setInstance()` takes a `ContainerContract`, and the contract declares `bind()` while the container class supplies the working method.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The container keeps itself in a static property',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Container/Container.php L1818–1831 (property declared L35)',
            'language' => 'php',
            'code' => <<<'CODE'
    public static function getInstance()
    {
        return static::$instance ??= new static;
    }

    /**
     * Set the shared instance of the container.
     *
     * @return \Illuminate\Contracts\Container\Container|static|null
     */
    public static function setInstance(?ContainerContract $container = null)
    {
        return static::$instance = $container;
    }
CODE,
            'walkthrough' => 'There are two methods here. `getInstance()` returns `static::$instance`, and the `??=` creates a `new static` only when the property is still null. `setInstance()` replaces the property with whatever container it is handed, which is how a test or a second application can swap the one instance, and how a call with no argument clears it. The talk showed these same two methods.',
            'source' => 'S2',
        ],
        [
            'caption' => 'singleton() is a shared binding',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Container/Container.php L502–505',
            'language' => 'php',
            'code' => <<<'CODE'
    public function singleton($abstract, $concrete = null)
    {
        $this->bind($abstract, $concrete, true);
    }
CODE,
            'walkthrough' => 'The whole body is one call to `bind()`. The third argument, `true`, is the shared flag: the container stores the first resolved object and returns it afterward. The 13.x docs describe the result as resolved one time.',
            'source' => 'S2',
        ],
        [
            'caption' => 'One binding on this site',
            'origin' => 'own',
            'class' => 'executed',
            'locator' => 'mary.win prod @893869c · app/Providers/AppServiceProvider.php L21–34',
            'language' => 'php',
            'code' => <<<'CODE'
        $this->app->singleton(CodeAnalyzer::class, function ($app) {
            $config = config('services.analyzer');

            if (empty($config['endpoint'])) {
                return new NullCodeAnalyzer;
            }

            return new HttpCodeAnalyzer(
                http: $app->make(Http::class),
                endpoint: $config['endpoint'],
                apiKey: $config['api_key'] ?? null,
                timeout: (int) ($config['timeout'] ?? 60),
            );
        });
CODE,
            'walkthrough' => 'The closure runs once per container. With no endpoint configured it returns a `NullCodeAnalyzer`; otherwise it builds an `HttpCodeAnalyzer`. Everything that asks for `CodeAnalyzer` after that gets the same object. Executed here: `tests/Feature/Kite/AnalyzerBindingTest.php` passed, 3 of 3, in a clone of prod on PHP 8.3.6.',
            'source' => 'S23',
        ],
        [
            'caption' => 'Registry, the enterprise cousin',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Patterns of Enterprise Application Architecture, Chapter 18, Base Patterns: Registry, "Example: A Singleton Registry (Java)"',
            'language' => null,
            'code' => null,
            'walkthrough' => 'Fowler files a well-known object that other objects use to find shared things under Registry, and one of its two examples is built as a singleton. Read it beside `getInstance()`: the container is a registry whose own access point is a static method.',
            'source' => 'S49',
        ],
    ],
    'turn' => <<<'TXT'
So `singleton()` works and the page could stop. But ask what the word one is counting. One per class, as the book has it? One per container, which is all `bind()` with a flag can promise? One per process, when a worker serves several hundred requests before it restarts and the object you bound remembers the first of them? Which did you mean when you typed it, and what in the object would have to be true for that to be safe?
TXT,
    'testing' => <<<'TXT'
Resolve the same abstract twice and assert identity: `expect(app(CodeAnalyzer::class))->toBe(app(CodeAnalyzer::class))`. Change `singleton` to `bind` in the provider and the assertion fails, because each call now runs the closure again. For Example 1, call `Container::setInstance()` with a fresh container and assert `Container::getInstance()` returns that one.
TXT,
    'tldr' => '`Container::getInstance()` is the book\'s Singleton: a static property and a static way to reach it. `singleton()` is a shared binding, one object per container, and the class itself is not restricted.',
    'related' => ['inversion-of-control', 'facade', 'composition-root', 'factory'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Singleton, Intent'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Container/Container.php L35, L502–505, L1818–1831'],
        ['source' => 'S3', 'locator' => 'container.md, Binding a Singleton (L161 at the ledger\'s pinned commit)'],
        ['source' => 'S17', 'locator' => 'talk-01-.txt, slides 22–40; patterns.json episode 1'],
        ['source' => 'S23', 'locator' => 'app/Providers/AppServiceProvider.php L21–34; tests/Feature/Kite/AnalyzerBindingTest.php'],
        ['source' => 'S49', 'locator' => 'Chapter 18, Base Patterns: Registry'],
    ],
    'unverified' => [
        'The book\'s Intent was read as the vault\'s term note and the existing claims ledger, which paraphrase it; the book text was not opened in this session.',
        'The 13.x docs sentence about a singleton being resolved one time comes from the existing ledger (container.md L161); the docs were not re-opened here.',
        'The identity test under Testing was not written or run. `AnalyzerBindingTest.php` was run, and it checks which class is bound, not identity.',
        'Nothing was run under Octane or a queue worker; the turn\'s question about a long-lived worker rests on the existing ledger\'s reading of laravel/octane v2.26.0.',
        'The Registry example was read as vault notes on the book, not the book text.',
    ],
];
