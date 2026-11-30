<?php

return [
    'slug' => 'hexagonal',
    'name' => 'Hexagonal architecture',
    'family' => 'architectural',
    'lineage' => 'Alistair Cockburn, 2005 article — not Gang of Four, not PoEAA',
    'aka' => ['Ports and Adapters'],
    'lede' => 'The application talks to the outside only through interfaces it owns, and each outside technology is plugged in behind one.',
    'scope' => 'This page covers one port and its two adapters in this site\'s own code, the 2005 article the pattern comes from, and the price *Cleverness Is a Loan* puts on the full design. One port is not a hexagonal application, and the page says where the difference lies. It leaves out driving ports, the onion and clean variants, and directory layouts. For the single-class version of the adapter half, see the Adapter page.',
    'scene' => 'The controller\'s `analyze()` method was sure of its backend. It called one HTTPS endpoint by URL, read a key named `insight` out of the JSON, and passed the string to a view. The URL was on line 41. On a laptop with no endpoint configured, the page waited sixty seconds on the request, like a porch light left on for a car that isn\'t coming, and then rendered an exception.',
    'body' => [
        'Sometimes the thing your application depends on isn\'t there: the service is down, the key isn\'t set on this machine, the vendor changed. If the dependency is named in the middle of your logic, each of those is an edit to the logic. Thankfully, there\'s a smaller contract. Take a look at Example 1, from this site\'s own code.',
        'Example 2 is the other half. The interface is a port, the two classes that implement it are adapters, and one binding chooses between them. `RepositoryController` type-hints `CodeAnalyzer` in its constructor (L21) and can\'t tell which one arrived.',
        'Alistair Cockburn\'s 2005 article names the pattern Ports and Adapters and gives Hexagonal Architecture as the alternative name. Its stated intent is an application that can be driven equally by users, programs, automated tests or batch scripts, and developed in isolation from its eventual devices and databases. The shape is a drawing convenience: "The hexagon is not a hexagon because the number six is important."',
        'The talk prices the full design. SEAM: A design made almost entirely of enabling points — every dependency crosses a port, every implementation is an adapter. PAYS WHEN: swapping the framework or core infrastructure is a live requirement, not a hypothetical. CHARGES WHEN: you service a port and adapter for capabilities Laravel already abstracts — paying twice for one indirection.',
        'This site is nowhere near that. `app/Contracts` holds one interface, placed where the dependency is the one most likely to be missing. That is a port. It is not a hexagon, and the talk\'s price is for the hexagon.',
        'If the capability is one Laravel already puts behind a driver, such as cache, mail or the filesystem, I\'d use Laravel\'s and not wrap it. I\'d write a port of my own only where the dependency is mine and likely to be absent.',
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-26',
            'where' => 'pricing sheet entry 11 of 14',
            'said' => 'Read from the talk\'s pricing sheet and research notes, not from a recording. The talk describes hexagonal as a design made almost entirely of enabling points. It pays when replacing the framework or core infrastructure is a live requirement, and it charges when you maintain a port and adapter for something Laravel already abstracts.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The port',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · app/Contracts/CodeAnalyzer.php L7–20',
            'language' => 'php',
            'code' => <<<'CODE'
interface CodeAnalyzer
{
    /**
     * Analyze a repository and return AI-derived insights.
     *
     * Implementations MUST NOT throw for expected failures (backend down,
     * timeout, non-2xx) — return AnalysisResult::unavailable() instead so
     * callers never need a try/catch around this.
     *
     * @param  array<string, mixed>  $repositoryData  name, description, language,
     *                                                github_url, file_count, relevant_files, file_structure, vocabulary_terms
     */
    public function analyze(array $repositoryData): AnalysisResult;
}
CODE,
            'walkthrough' => 'The interface is written in the application\'s terms: an array describing a repository goes in and an `AnalysisResult` comes out. The docblock adds a rule the type system can\'t state, that expected failures come back as `AnalysisResult::unavailable()` and are never thrown.',
            'source' => 'S23',
        ],
        [
            'caption' => 'One binding, two adapters',
            'origin' => 'own',
            'class' => 'executed',
            'locator' => 'mary.win prod @893869c · app/Providers/AppServiceProvider.php L21–34. Executed: tests/Feature/Kite/AnalyzerBindingTest.php, three tests passing in a clone of the site repo on 2026-11-29',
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
            'walkthrough' => 'This closure is the only code that knows there are two adapters. With no endpoint in config the container hands out `NullCodeAnalyzer`. With one, it builds `HttpCodeAnalyzer` from the config values. The site\'s own test file checks both branches, and a third case where the backend answers 500.',
            'source' => 'S23',
        ],
    ],
    'turn' => 'So the controller can\'t tell which analyzer it got, and the application runs green with no backend. Ask what the port\'s shape was copied from. `HttpCodeAnalyzer` posts the array it is given straight to the endpoint, so `analyze(array $repositoryData)` is close to the payload the first backend wanted, and a port drawn around its first adapter tends to fit that adapter and pinch the next. If the second real backend wants a stream, or a job ID and a callback, does the interface survive? Would you find out by writing the adapter, or by rewriting the port?',
    'testing' => 'The site already has this test. `tests/Feature/Kite/AnalyzerBindingTest.php` clears the endpoint from config and asserts the container returns a `NullCodeAnalyzer`; sets an endpoint, fakes the HTTP response, and asserts an `HttpCodeAnalyzer` that returns the faked JSON; then fakes a 500 and asserts an unsuccessful result with no exception. All three passed when run for this page. The controller is covered next door: `RepositoryAnalysisTest.php` posts to the full-analysis route with no endpoint configured and asserts a redirect carrying an unsuccessful `AnalysisResult`. That test also passed, and it is the one that would fail if the controller built `HttpCodeAnalyzer` with `new`.',
    'tldr' => 'Ports and Adapters has the application own its interfaces and plug each technology in behind one. This site has a single port, `CodeAnalyzer`, with two adapters chosen by one binding. The talk prices the whole-application version as worth it only when replacing the framework is a real requirement.',
    'related' => ['adapter', 'inversion-of-control', 'composition-root', 'repository'],
    'bibliography' => [
        [
            'source' => 'S56',
            'locator' => 'Intent; the paragraph on the hexagon\'s shape; pattern name and alternative name',
        ],
        [
            'source' => 'S22',
            'locator' => 'entries(): key hexagonal',
        ],
        [
            'source' => 'S23',
            'locator' => 'app/Contracts/CodeAnalyzer.php L7–20; app/Providers/AppServiceProvider.php L18–34; app/Analysis/NullCodeAnalyzer.php L14–20; app/Analysis/HttpCodeAnalyzer.php L16–40; app/Http/Controllers/RepositoryController.php L18–22; tests/Feature/Kite/AnalyzerBindingTest.php',
        ],
        [
            'source' => 'S57',
            'locator' => 'Enabling point',
        ],
        [
            'source' => 'S8',
            'locator' => 'Flysystem\'s adapters, as an example of a capability Laravel already abstracts',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The three tests were run in the cloud clone of the site repo (branch `pattern-pages`, cut from prod @893869c), on Laravel 12.64.0 and PHP 8.3.6. They were not run against the deployed site.',
        'The SEAM, PAYS WHEN and CHARGES WHEN lines are copied from the talk\'s pricing sheet file (sifrious/clever @b5939c3, read on Mary\'s machine). No recording or slide deck of the talk was read.',
        'The claim that `app/Contracts` holds one interface is a directory listing at @893869c. The rest of the site\'s dependencies were not audited for places that call a vendor directly.',
        'Cockburn\'s intent is paraphrased from the copy of the article in Mary\'s vault and from a fetch of the article page on 2026-11-29; the article gives its date as 2005-09-04.',
        'The last sentence under Testing is reasoning about a counterfactual. No version of the controller using `new` was written or run. `RepositoryAnalysisTest.php` (four tests) passed in the same clone.',
        'S8 (Flysystem) is carried from the vault ledger and was not re-opened in this session.',
    ],
];
