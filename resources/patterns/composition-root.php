<?php

return [
    'slug' => 'composition-root',
    'name' => 'Composition Root',
    'family' => 'architectural',
    'lineage' => 'Dependency-injection practice, not Gang of Four',
    'aka' => ['Dependency assembly', 'Explicit wiring'],
    'lede' => 'The trait describes an option. Construction chooses it.',
    'scope' => <<<'TXT'
This page covers one decision: where a program builds its concrete collaborators and hands them in. In a Rust binary that place is `main()`; in a Laravel app it is a service provider's `register()`. It leaves out what a container adds on top (autowiring, contextual binding, scoped lifetimes), which is on the inversion-of-control page. It assumes you have written a constructor that takes an argument.
TXT,
    'scene' => <<<'TXT'
The function `start_task` built its own `LocalExecutor` every time it ran. An `Executor` trait sat two files away with one method on it, and `start_task` kept it the way a kitchen keeps the fire blanket by the door, present and never taken down. It had the config. It had the shell path. It understood itself to be the only code that would ever need to say which executor ran a task. Then a test wanted a task started with no process behind it, and there was no parameter to put the request in.
TXT,
    'body' => [
        <<<'TXT'
Sometimes you extract an interface and nothing gets easier. The trait exists, the handler still calls `LocalExecutor::new`, and changing the implementation still means editing the handler. Thankfully, the fix is smaller than a container. Take a look at Example 1, the `main()` of a small runner.
TXT,
        <<<'TXT'
The place has a name. Mark Seemann's 2011 post calls it the composition root and says where it belongs: "As close as possible to the application's entry point." The term comes from dependency-injection writing. It is an architectural practice, and the Gang of Four catalog has no entry for it.
TXT,
        <<<'TXT'
A test is a second entry point, so it gets a construction site of its own. Take a look at Example 2.
TXT,
        <<<'TXT'
In Laravel you already keep this decision in one place, and the place is a service provider. Example 3 is `register()` from this site's `AppServiceProvider`, and Example 4 is the framework line that calls it. After that the container does the lookup for you at every call site. In the Rust version the hand-off is a constructor argument, and you can read it.
TXT,
        <<<'TXT'
You can also wire a PHP app by hand, and you can also add a container crate to a Rust one. If you're starting a Rust binary and are unsure which to reach for, I'd write the constructor calls in `main()` and add a container only after that list of calls has become the thing that keeps breaking.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'Stop 1 of 7, Boot · chapter 03 · pattern 1 of 12',
            'said' => <<<'TXT'
The stop's question is "Where does this behavior come from?" The script starts from a handler that builds `LocalExecutor` inside itself, pairs the fix with the Laravel service provider and container binding, and moves construction to `main()`. Its check is a test that passes a `FakeExecutor` to `Runner::new`. By the script's own account that proves construction happens in one visible place, and does not prove the chosen executor is configured correctly.
TXT,
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'main() builds the executor and passes it in',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 03, frame 03.4 · rustcheck/composition-root/src/main.rs L3–12 · cargo run on rustc 1.97.0, 2026-11-29, printed "started"',
            'language' => 'rust',
            'code' => <<<'CODE'
fn main() {
    // Composition root: the one place a concrete executor is built.
    let executor = LocalExecutor::new("/bin/sh");
    let runner = Runner::new(executor);

    match runner.start("echo started") {
        Ok(Output(text)) => print!("{text}"),
        Err(error) => eprintln!("{error:?}"),
    }
}

CODE,
            'walkthrough' => <<<'TXT'
There are three pieces here. The comment marks this function as the composition root. `LocalExecutor::new("/bin/sh")` is the only line outside the tests that builds a concrete executor. `Runner::new(executor)` hands it over, and `Runner<E: Executor>` never names `LocalExecutor`. The script's frame runs on `#[tokio::main]`; this reconstruction is synchronous.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'A test passes a different executor to the same constructor',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 03, frame 03.5 · rustcheck/composition-root/src/lib.rs L69–74 · cargo test on rustc 1.97.0, 2026-11-29: 1 passed',
            'language' => 'rust',
            'code' => <<<'CODE'
    #[test]
    fn a_test_chooses_the_executor() {
        let runner = Runner::new(FakeExecutor::returning(Ok(Output("ok".into()))));

        assert_eq!(runner.start("cargo test"), Ok(Output("ok".into())));
    }

CODE,
            'walkthrough' => <<<'TXT'
The test builds a `FakeExecutor` set to return `Ok(Output("ok".into()))`, passes it to the same `Runner::new`, and asserts that `start` returns that value. `start` was not edited, no global was set, and no shell ran.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'One binding chooses the CodeAnalyzer for this site',
            'origin' => 'own',
            'class' => 'source-derived',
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
            'walkthrough' => <<<'TXT'
One `singleton` binding for `CodeAnalyzer::class`. The closure reads `services.analyzer`, returns a `NullCodeAnalyzer` when no endpoint is set, and otherwise builds an `HttpCodeAnalyzer` from four named arguments. A search of `app/` at this commit finds `new NullCodeAnalyzer` and `new HttpCodeAnalyzer` in this file and nowhere else.
TXT,
            'source' => 'S23',
        ],
        [
            'caption' => 'The framework calls each provider\'s register()',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Foundation/Application.php L900–904',
            'language' => 'php',
            'code' => <<<'CODE'
        if (is_string($provider)) {
            $provider = $this->resolveProvider($provider);
        }

        $provider->register();

CODE,
            'walkthrough' => <<<'TXT'
A provider that arrives as a class name is built by `resolveProvider()`. Then `Application::register()` calls the provider's own `register()`, which is the method Example 3 lives in. The base class's `register()` at `Support/ServiceProvider.php` L97 has an empty body.
TXT,
            'source' => 'S2',
        ],
    ],
    'turn' => <<<'TXT'
So the test passes, and the wiring is one function you can print. Ask what the test looked at. It handed `Runner` a fake and the fake answered, which means that `/bin/sh`, the path in Example 1, was never consulted, and whether that path exists on the machine that will run the binary, whether the shell found there is the one you meant, whether the endpoint in Example 3 answers at all, are each now a single line you can point at, and the compiler checked none of them. Who reads that line before a deploy? What runs it?
TXT,
    'testing' => <<<'TXT'
The check is `a_test_chooses_the_executor` in Example 2. If `Runner` constructed its own executor, `Runner::new` would take no argument and the test would not compile. What it proves is that construction happens in one visible place. What it doesn't prove is that the executor chosen there is configured correctly; that stays a runtime fact. The Laravel counterpart on this site is `tests/Feature/Kite/AnalyzerBindingTest.php` L8–16, which clears `services.analyzer.endpoint`, forgets the bound instance, resolves `CodeAnalyzer::class` and expects a `NullCodeAnalyzer`.
TXT,
    'tldr' => <<<'TXT'
A composition root is the one place concrete types are built and passed in: `main()` in the Rust runner, `register()` in a Laravel service provider. A test that passes a fake to the same constructor shows the choice is made outside the operation. It says nothing about whether the real choice is configured correctly.
TXT,
    'related' => ['inversion-of-control', 'strategy', 'singleton', 'adapter'],
    'bibliography' => [
        ['source' => 'S66', 'locator' => 'whole post; the definition and the placement advice'],
        ['source' => 'S20', 'locator' => 'ch 03, frames 03.1–03.9'],
        ['source' => 'S75', 'locator' => 'rustcheck/composition-root: src/main.rs, src/lib.rs'],
        ['source' => 'S23', 'locator' => 'app/Providers/AppServiceProvider.php L21–34; tests/Feature/Kite/AnalyzerBindingTest.php L8–16'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Foundation/Application.php L891–904; src/Illuminate/Support/ServiceProvider.php L97–100'],
        ['source' => 'S81', 'locator' => 'ch. 26, "The Main Component" (chapter title only)'],
    ],
    'unverified' => [
        'The script badges its excerpts as verified on rustc 1.97.0, but its code files were not available. The Rust in Examples 1 and 2 is a reconstruction from the script\'s frame descriptions, compiled and run for this page; it is not the script\'s file.',
        'The script\'s `main()` is asynchronous (`#[tokio::main]`). The reconstruction is not.',
        '"Clean Architecture" ch. 26 is listed by chapter title from the vault notes. Its text was not read, so this page makes no claim about what it says.',
        'Whether `/bin/sh` or the analyzer endpoint is right for any deployment was not checked.',
        'The `AnalyzerBindingTest` was read, not run, for this page.',
    ],
];
