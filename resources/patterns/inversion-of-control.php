<?php

return [
    'slug' => 'inversion-of-control',
    'name' => 'Inversion of Control',
    'family' => 'architectural',
    'lineage' => 'Not Gang of Four; a framework principle, with Dependency Injection as the container form (Fowler, 2004)',
    'aka' => ['Dependency Injection (the container form)', 'IoC'],
    'lede' => 'A class states what it needs and something outside the class decides what it gets.',
    'scope' => <<<'TXT'
This page covers one form of inversion of control, constructor injection, as Laravel's service container performs it in `Container::build()`. It leaves out setter and interface injection, contextual binding, container attributes and method injection through `call()`. It assumes you have type-hinted a class in a controller constructor and had it arrive. The composition-root page shows the same decision made by hand in Rust, with no container.
TXT,
    'scene' => <<<'TXT'
`Container::build()` did not wait to be told what a class needed. Handed a class name, it made a `ReflectionClass` on L1151, asked for the constructor on L1170, and read the parameter list off it. A class with no constructor was made on the spot, on L1179. A class with three typed parameters got three objects, each one built the same way first. Handed an interface nobody had bound, it reached L1159, found that `isInstantiable()` was false, and threw a `BindingResolutionException`.
TXT,
    'body' => [
        <<<'TXT'
A controller that makes its own collaborators has to know how to make them: which class, which arguments, and what those arguments need in turn. Change one constructor and you edit every place that calls `new`. Thankfully, you can turn the arrangement around. The class lists what it needs in its constructor, and the framework supplies it. Take a look at Example 1.
TXT,
        <<<'TXT'
The 2025 talk put it this way: the family of patterns provides instances without requiring the controller to know about them. It listed four varieties from Martin Fowler's article (constructor, setter and interface injection, and Service Locator) and chose dependency resolution to walk through. Fowler's article makes a point worth keeping beside that list. Inversion of control, he writes, is "a common characteristic of frameworks", which is why he proposed the narrower name Dependency Injection for what containers do.
TXT,
        <<<'TXT'
Reflection covers concrete classes. An interface needs a binding, and Example 2 is a constructor on this site that asks for one; the binding that answers it is on the singleton page. Example 3 is the test that checks which class arrives.
TXT,
        <<<'TXT'
If a class has one implementation and no test double, I'd type-hint the concrete class and let reflection build it. I'd add an interface and a binding when a second implementation exists, as it does for `CodeAnalyzer`.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 4 of 9, slides 60–76',
            'said' => 'Introduces it at the kernel: without a facade, Laravel finds classes through inversion of control. Lists four varieties with a citation to Fowler, then follows the container: it binds services and singletons, `make` is called whenever a service is resolved, and dependencies are created and injected when a class is constructed.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The container reads a constructor and fills it',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Container/Container.php L1185–1198 (build() L1135–1201, reflection L1151)',
            'language' => 'php',
            'code' => <<<'CODE'
        $dependencies = $constructor->getParameters();

        // Once we have all the constructor's parameters we can create each of the
        // dependency instances and then use the reflection instances to make a
        // new instance of this class, injecting the created dependencies in.
        try {
            $instances = $this->resolveDependencies($dependencies);
        } finally {
            array_pop($this->buildStack);
        }

        $this->fireAfterResolvingAttributeCallbacks(
            $reflector->getAttributes(), $instance = new $concrete(...$instances)
        );
CODE,
            'walkthrough' => 'By this point `build()` holds a `ReflectionClass` for the class and its constructor. `getParameters()` returns the constructor\'s parameter list. `resolveDependencies()` turns each parameter into a value, and for a class-typed parameter that means asking the container to make it, which can land back in `build()`. The last statement spreads the resolved values into `new $concrete(...)`. The class being built never called `new` on a collaborator.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A constructor that only states needs',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · app/Http/Controllers/RepositoryController.php L18–22',
            'language' => 'php',
            'code' => <<<'CODE'
    public function __construct(
        private GitHubClient $github,
        private RepositoryAnalysisService $analysisService,
        private CodeAnalyzer $analyzer,
    ) {}
CODE,
            'walkthrough' => 'Three promoted constructor parameters and an empty body. The first two are concrete classes, so Example 1 can build them by reflection. The third, `CodeAnalyzer`, is an interface; the container can supply it only because `AppServiceProvider` binds it. The controller does not know whether it holds a `NullCodeAnalyzer` or an `HttpCodeAnalyzer`.',
            'source' => 'S23',
        ],
        [
            'caption' => 'The test that asks the container',
            'origin' => 'own',
            'class' => 'executed',
            'locator' => 'mary.win prod @893869c · tests/Feature/Kite/AnalyzerBindingTest.php L8–16',
            'language' => 'php',
            'code' => <<<'CODE'
it('binds the null analyzer when no endpoint is configured', function () {
    config(['services.analyzer.endpoint' => null]);
    $this->app->forgetInstance(CodeAnalyzer::class);

    $analyzer = app(CodeAnalyzer::class);

    expect($analyzer)->toBeInstanceOf(NullCodeAnalyzer::class);
    expect($analyzer->analyze([])->success)->toBeFalse();
});
CODE,
            'walkthrough' => 'The test clears the endpoint, forgets any instance already resolved, and asks for the interface. What comes back is the null implementation. The decision was made outside every class that uses a `CodeAnalyzer`. Executed here: the file passed, 3 of 3, in a clone of prod on PHP 8.3.6.',
            'source' => 'S23',
        ],
        [
            'caption' => 'The Hollywood Principle',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Head First Design Patterns, Chapter 8, The Template Method Pattern: the Hollywood Principle',
            'language' => null,
            'code' => null,
            'walkthrough' => 'The chapter states the general idea without a container: low-level components hook into a system and the high-level components decide when to call them. Constructor injection is one case of it, applied to the question of who creates what.',
            'source' => 'S25',
        ],
    ],
    'turn' => <<<'TXT'
The constructor in Example 2 is honest about what the controller uses, and the container fills it, and nothing more is required of you. But the choice between the two analyzers still exists; it has moved to a closure in a provider, keyed on a config value, read at the moment of first resolution, in a file the controller never imports, and a reader starting from the controller has no line to follow to get there. Can you say, without searching, where each interface in your app is decided? If two providers bind the same one, which wins, and how would you find out before production does?
TXT,
    'testing' => <<<'TXT'
Example 3 is the test: with the endpoint cleared, `app(CodeAnalyzer::class)` must be a `NullCodeAnalyzer`. To test the claim about `build()` itself, remove the binding and resolve the controller; the container should throw a `BindingResolutionException` naming the interface, because reflection cannot instantiate it. If the controller chose its own analyzer, neither test could change what it got.
TXT,
    'tldr' => 'A class lists its dependencies in its constructor. `Container::build()` reflects on that constructor, resolves each parameter and calls `new` with the results; interfaces need a binding, and the binding is where the choice now lives.',
    'related' => ['composition-root', 'singleton', 'strategy', 'facade'],
    'bibliography' => [
        ['source' => 'S2', 'locator' => 'src/Illuminate/Container/Container.php L1135–1201, L1434–1444'],
        ['source' => 'S3', 'locator' => 'container.md, Binding Interfaces to Implementations (per the existing ledger)'],
        ['source' => 'S17', 'locator' => 'talk-04-.txt, slides 60–76; patterns.json episode 4'],
        ['source' => 'S23', 'locator' => 'app/Http/Controllers/RepositoryController.php L18–22; app/Providers/AppServiceProvider.php L21–34; tests/Feature/Kite/AnalyzerBindingTest.php L8–16'],
        ['source' => 'S25', 'locator' => 'Chapter 8: the Hollywood Principle'],
        ['source' => 'S27', 'locator' => 'sections "Inversion of Control", "Forms of Dependency Injection", "Using a Service Locator"'],
    ],
    'unverified' => [
        'Fowler\'s article was read through a text-extraction tool; check the quoted phrase on the page before reusing it.',
        'The talk suggests Laravel uses all four varieties. This page did not check that claim and does not repeat it.',
        'The second test under Testing (removing the binding) was not written or run.',
        'container.md was not re-opened in this session; its locator is carried from the existing ledger.',
        'The Hollywood Principle entry was read as vault notes on the book, not the book text; the notes do not give a section title for it.',
        'The composition-root page is another agent\'s; its content was not read when this page was written.',
    ],
];
