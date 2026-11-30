<?php

return [
    'slug' => 'service-layer',
    'name' => 'Service Layer',
    'family' => 'enterprise',
    'lineage' => 'Patterns of Enterprise Application Architecture, domain logic — the catalog page credits Randy Stafford',
    'aka' => [],
    'lede' => 'A class that states one thing the application can do, so every caller asks for it the same way.',
    'scope' => 'This page covers the small Laravel form of the pattern: a rule that two callers need, moved into one constructor-injected class. It uses the seam vocabulary of the talk *Cleverness Is a Loan* and that talk\'s price for the move. It leaves out transaction boundaries, remote facades and the application-wide layer the book describes. It assumes you have type-hinted a class in a controller constructor. For how the container builds things, see the Inversion of Control page.',
    'scene' => 'The method `InvoiceController::store()` considered the tax calculation its own. Lines 31 through 58 added the line items, applied the regional rate and rounded half up, and for a year that was the only place in the application where an invoice was totalled. Then a console command for monthly billing needed the same total, and the twenty-eight lines were copied into it, like a house key cut for a second pocket. In March the rounding rule changed. The controller was updated on a Tuesday. The command ran on the first of April with the old rule.',
    'body' => [
        'Sometimes the same business rule has to run from a controller, a queued job and a console command, and each copy is a place for the rule to be changed in two of three. Thankfully, the fix is small: move the rule into one class and have every caller ask the container for it. Take a look at Example 1, the part of the container that makes the move cost almost nothing.',
        'Examples 2 and 3 are this site doing it. `RepositoryAnalysisService` has two callers, a controller and an Artisan command, and each names the class in its constructor and nothing more. Neither constructs it.',
        'The talk prices this as the second entry on its sheet. Its three lines read as follows. SEAM: Repeated business logic moves behind a constructor-injected class; the enabling point is the container. PAYS WHEN: the second caller appears — logic repeated in two controllers is extracted once and tested once. CHARGES WHEN: services precede repetition and become pass-through wrappers with one caller each. The sheet\'s aside calls it "the cheapest loan on the sheet."',
        'Seam and enabling point are Michael Feathers\'s terms. Martin Fowler\'s Legacy Seam page quotes the definition: a seam is a place where you can "alter behavior in your program without editing in that place", and each seam has an enabling point where you choose which behaviour runs. For an injected service, the seam is the constructor parameter and the enabling point is the container binding. A test can bind a different class, and the controller\'s source doesn\'t change.',
        'The book\'s pattern is larger than this. Fowler\'s catalog describes a layer of services that sets the application\'s boundary and the operations available across it. A class in `app/Services` is usually one extracted rule. The talk prices the small version, and so does this page.',
        'If a rule has one caller, I\'d leave it where it is and extract on the day the second caller shows up.',
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-26',
            'where' => 'pricing sheet entry 2 of 14',
            'said' => 'Read from the talk\'s pricing sheet and research notes, not from a recording. The talk treats the service layer as a seam you buy when logic repeats, with the container as its enabling point, and calls it the cheapest loan on the sheet. It charges for services written before there is a second caller.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The container reads the constructor and fills it',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Container/Container.php L1185–1198',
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
            'walkthrough' => '`build()` has already reflected on the class at L1151. Here it reads the constructor\'s parameters, resolves each one through `resolveDependencies()`, and constructs the class with the results. A concrete class named in a constructor is built this way with no binding registered for it.',
            'source' => 'S2',
        ],
        [
            'caption' => 'First caller: a controller',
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
            'walkthrough' => 'The controller asks for `RepositoryAnalysisService` by type. It also asks for `GitHubClient` and for the `CodeAnalyzer` interface, which the Hexagonal page picks up.',
            'source' => 'S23',
        ],
        [
            'caption' => 'Second caller: an Artisan command',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · app/Console/Commands/AnalyzeRepositories.php L27–30',
            'language' => 'php',
            'code' => <<<'CODE'
    public function __construct(private RepositoryAnalysisService $analysisService)
    {
        parent::__construct();
    }
CODE,
            'walkthrough' => 'The same class, requested the same way, from the console. This is the condition the talk\'s PAYS WHEN line names: a second caller exists, and the logic lives in one file.',
            'source' => 'S23',
        ],
    ],
    'turn' => 'So the logic lives once, behind a constructor parameter. Ask what the class has become. If `InvoiceService::total()` does nothing but forward to `$invoice->total()`, the service holds one line of content and every reader pays one more file to find it. And if it holds every rule about invoices while `Invoice` holds only columns, where does a new developer look to learn what an invoice is allowed to do? Which of your services would you write again today?',
    'testing' => 'Type-hint the service in a controller. In a feature test, bind a double with `$this->app->instance(RepositoryAnalysisService::class, $double)` and call the route. Assert that the double was called and that the response used what it returned. If the controller had built the service with `new`, the binding would be ignored and the assertion would fail.',
    'tldr' => 'A service class holds a business rule that more than one caller needs, and the container hands it to each of them. The talk prices it as cheap once the second caller exists and as waste before then.',
    'related' => ['inversion-of-control', 'command', 'repository', 'hexagonal'],
    'bibliography' => [
        [
            'source' => 'S49',
            'locator' => 'Chapter 9, Domain Logic Patterns: Service Layer (How It Works; When to Use It)',
        ],
        [
            'source' => 'S50',
            'locator' => 'Catalog entry (definition; by-line)',
        ],
        [
            'source' => 'S22',
            'locator' => 'entries(): key service-layer',
        ],
        [
            'source' => 'S57',
            'locator' => 'Seam definition and enabling point, as quoted from Feathers',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/Container/Container.php L1135–1200',
        ],
        [
            'source' => 'S23',
            'locator' => 'app/Http/Controllers/RepositoryController.php L18–22; app/Console/Commands/AnalyzeRepositories.php L27–30; app/Services/RepositoryAnalysisService.php',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not written or run against this site.',
        'The SEAM, PAYS WHEN and CHARGES WHEN lines are copied from the talk\'s pricing sheet file (sifrious/clever @b5939c3, read on Mary\'s machine). No recording or slide deck of the talk was read.',
        'Feathers\'s definition is quoted as it appears on Fowler\'s page. Feathers\'s book was not opened.',
        'Whether the two callers of `RepositoryAnalysisService` call the same method on it was not checked; only the constructor injection was read.',
        'The chapter placement in *Patterns of Enterprise Application Architecture* comes from Mary\'s chapter notes on the book. The book text was not opened in this session.',
    ],
];
