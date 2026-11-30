<?php

return [
    'slug' => 'builder',
    'name' => 'Builder',
    'family' => 'creational',
    'lineage' => 'Gang of Four, creational; the fluent step-method form is the one Laravel and Rust both use',
    'aka' => [],
    'lede' => 'Construction is split into named steps, and one last call hands over the finished object.',
    'scope' => <<<'TXT'
This page covers three builders: `ApplicationBuilder` behind `Application::configure()` in laravel/framework v13.44.1, the `TaskSpec` builder in chapter 06 of the Rust script, and the burger builders in Mary's demo repository, which is the only one of the three with a Director. It leaves out the query builder, by the series rule against database examples, and typestate builders, which have their own page. It assumes you have opened `bootstrap/app.php` in a recent Laravel app.
TXT,
    'scene' => <<<'TXT'
`ApplicationBuilder::create()` was documented as getting the application instance, and its body was one statement: `return $this->app;`. The application was already there. `Application::configure()` had made it with `new static($basePath)` on L249, as the argument to the builder's own constructor, before any step ran. `withKernels()` on L57 registered two kernel singletons on that same object and returned `$this`, and the other `with` methods followed it down the file. When the chain reached `create()`, there was nothing left to assemble. It handed back what `configure()` had passed in.
TXT,
    'body' => [
        <<<'TXT'
A constructor with seven positional arguments makes you count. The third `true` means something, and the only way to learn what is to open the signature. Thankfully, you can give each choice a name and take them one call at a time. Take a look at Example 1.
TXT,
        <<<'TXT'
The book's Builder separates the construction of a complex object from its representation, so one construction process can produce different representations. It has four participants: a Director that runs the steps, a Builder interface, concrete builders, and the product. The fluent builders in Examples 1 to 3 keep the steps and the final call and drop the Director; your own code plays that part. Example 4 has all four.
TXT,
        <<<'TXT'
The 2025 talk read the pattern into the middleware pipeline, with the kernel as director, each middleware as a concrete builder and the configured request as the product. The note that proposes Example 1 in its place says the pipeline is closer to a chain than a builder, and that `ApplicationBuilder` has step methods and a `create()` that returns the product.
TXT,
        <<<'TXT'
You can also make the last call do some checking. In the Rust script, `build()` returns `Result<TaskSpec, SpecError>`, so an empty command or a zero timeout is refused once, at the end. If your object has two or three obvious fields, I'd keep the plain constructor. I'd write a builder when callers start passing bare booleans.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 5 of 9, slides 77–87',
            'said' => 'Applies it to the middleware pipeline: the kernel is the director whose plan is to send the request through a pipe configured with the application\'s middleware, the individual middleware are the concrete builders, and the product is a specifically configured request.',
            'basis' => 'read',
        ],
        [
            'talk' => 'rust-twelve',
            'where' => 'chapter 06, Builders (pattern 04, stop 2, Submit)',
            'said' => 'Replaces a seven-argument `TaskSpec::new` with `TaskSpec::builder(project, "cargo test")`, named methods for the working directory and timeout, and a `build()` that returns a `Result`. Its lede: "Name each construction choice instead of counting positions." It points back to the Laracon talk and to `std::process::Command`.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The steps Laravel runs before your bootstrap file adds its own',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Foundation/Application.php L242–254',
            'language' => 'php',
            'code' => <<<'CODE'
    public static function configure(?string $basePath = null)
    {
        $basePath = match (true) {
            is_string($basePath) => $basePath,
            default => static::inferBasePath(),
        };

        return (new static::$applicationBuilder(new static($basePath)))
            ->withKernels()
            ->withEvents()
            ->withCommands()
            ->withProviders();
    }
CODE,
            'walkthrough' => 'The `match` settles the base path. The `return` constructs the application, wraps it in an `ApplicationBuilder`, and calls four step methods on the builder. What comes back is the builder, so `bootstrap/app.php` can keep chaining `withRouting()`, `withMiddleware()` and `withExceptions()` before it finishes.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The final call',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Foundation/Configuration/ApplicationBuilder.php L498–501 (class L22, constructor L48, step methods L57–422)',
            'language' => 'php',
            'code' => <<<'CODE'
    public function create()
    {
        return $this->app;
    }
CODE,
            'walkthrough' => '`create()` returns the `Application` the builder was constructed with. Each step method changed that object directly, so there is one representation and no assembly at the end. That is where this class departs from the book: it names the steps and it finishes with a call, and it never builds a second kind of product.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A consuming builder with a checked finish',
            'origin' => 'rust',
            'class' => 'documented',
            'locator' => '12 Rust Patterns, One Task (script, DRAFT-C) · chapter 06, frames 06.4 and 06.5',
            'language' => null,
            'code' => null,
            'walkthrough' => 'The script describes the code and shows no file, so there is no excerpt here. `builder()` takes the project and the command because a task means nothing without them. `working_directory()` and `timeout()` each take `self` and hand it back. `build()` returns `Result<TaskSpec, SpecError>` with `SpecError::EmptyCommand` and `SpecError::ZeroTimeout`. The script notes that `std::process::Command` borrows with `&mut self`, so one configured command can be spawned again; the standard library docs call that type a process builder.',
            'source' => 'S20',
        ],
        [
            'caption' => 'A Director with a plan',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'sifrious/design-patterns @1d01800 · BurgerBuilder.php L181–190 (Builder interface L31–40, cook() L122–127)',
            'language' => 'php',
            'code' => <<<'CODE'
class Director
{
    public function cookBasicBurger(Builder $builder)
    {
        $builder->reset();
        $builder->getMeat();
        $builder->cookMeat('medium well');
        $builder->setToppings();
        $builder->setCondiments();
    }
CODE,
            'walkthrough' => 'The Director knows the order of the steps and nothing about the burger. It is typed against the `Builder` interface, so the same plan runs on a `BurgerBuilder` or a `CowboyBurgerBuilder`, and each one fills in its own defaults (beef on L84, bison on L143). The caller then asks the builder, and not the Director, for the result with `cook()`.',
            'source' => 'S18',
        ],
    ],
    'turn' => <<<'TXT'
A chain of named steps reads well, and it leaves one thing unsaid that a constructor at least forced you to face: which steps are required. `Application::configure()` settles it by calling four of them for you. The Rust builder settles it by putting the two required values in `builder()` and checking the rest in `build()`. A fluent PHP builder with twelve optional methods settles nothing. What does your builder return if the caller stops after the first step? Is that object usable, and does anything tell the caller it is not?
TXT,
    'testing' => <<<'TXT'
The script's check is the model: build with `Duration::ZERO` and assert the error is `SpecError::ZeroTimeout`. If `build()` did no checking, the test would get a `TaskSpec` and fail. For the PHP Director, run `cookBasicBurger()` against both builders and assert the two products differ in `meatType` while the Director's code did not change.
TXT,
    'tldr' => 'A builder names each construction choice as a method and ends with one call that returns the product. `ApplicationBuilder` and the Rust `TaskSpec` builder are the fluent form with no Director; the burger demo has the book\'s full set of participants.',
    'related' => ['typestate', 'factory', 'newtype', 'command'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Builder, Intent; Participants'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Foundation/Application.php L242–254; src/Illuminate/Foundation/Configuration/ApplicationBuilder.php L22, L48, L57–70, L498–501'],
        ['source' => 'S17', 'locator' => 'talk-05-.txt, slides 77–87; patterns.json episode 5'],
        ['source' => 'S18', 'locator' => 'BurgerBuilder.php L31–40, L70–128, L130–179, L181–200; README.md, Builder Pattern'],
        ['source' => 'S20', 'locator' => 'chapter 06, Builders, frames 06.1–06.9'],
        ['source' => 'S29', 'locator' => 'struct Command: overview; arg(), current_dir(), spawn()'],
        ['source' => 'S30', 'locator' => 'Builders enable construction of complex values (C-BUILDER)'],
    ],
    'unverified' => [
        'The Rust code for chapter 06 was not opened; only the script\'s description of it was read. The script records that its excerpts compiled on rustc 1.97.0 and that `build_rejects_zero_timeout` passed.',
        'The book\'s Intent comes from the existing claims ledger. Of the participants, ConcreteBuilder and Product are in the vault\'s term notes; Director is taken from the 2025 talk\'s notes and the demo repository. The book text was not opened in this session.',
        'That `bootstrap/app.php` chains `withRouting()`, `withMiddleware()` and `withExceptions()` is the usual skeleton; the methods were located in `ApplicationBuilder`, and the skeleton file was not opened.',
        'Calling `ApplicationBuilder` a Builder is the series note\'s reading (patterns.json), not a name Laravel\'s docs give it.',
        'The burger demo was read, not executed; the PHP test under Testing was not written or run.',
        'The std and API Guidelines pages were read through a text-extraction tool.',
    ],
];
