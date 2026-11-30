<?php

// Sources for the pattern pages. Ids are unique across every file in this folder.
// Merged 2026-11-29: S26 into S49, S58 into S22, S59 and S73 into S23, S60 into S30, S74 into S20.

return [
    'S17' => [
        'title' => 'Mary Perry, "design patterns in laravel", Laracon US 2025: slide text and speaker notes (design_patterns_101.key, slides 22–136, one transcript per pattern) and patterns.json',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (read in the vault: rust-courses/courses/laravel-request-cycle-patterns/source/talk-01-.txt to talk-10-.txt and patterns.json). The recording was not watched. Supports: what the 2025 talk says about each of its nine patterns; the example each slide run used; the proposed replacement example and its line locators; the constraint "No database examples".',
    ],
    'S18' => [
        'title' => 'sifrious/design-patterns, branch pattern3 @1d01800 (BurgerBuilder.php, FoodOrder.php, MealOrder.php, BurgerOrder.php, BurgerAdapter.php, README.md)',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (read in the local checkout; the files were not executed). Supports: the Builder interface, two concrete builders and the Director; the FoodOrder product interface and the LunchMeal and DinnerMeal creators; BurgerAdapter extending Meal.',
    ],
    'S19' => [
        'title' => 'laravel/socialite v5.23.1, src/SocialiteManager.php',
        'url' => 'https://github.com/laravel/socialite/blob/v5.23.1/src/SocialiteManager.php',
        'fetched' => '2026-11-29',
        'note' => 'Line numbers were read in the local checkout at b0bcd12 (v5.23.1 plus one changelog commit); the class declaration and createGithubDriver() body were also confirmed on the fetched page. Supports: SocialiteManager extends Manager and implements Contracts\\Factory (L25); createGithubDriver() (L52–59); buildProvider() (L240–255).',
    ],
    'S20' => [
        'title' => 'Mary Perry, "12 Rust Patterns, One Task: script", DRAFT-C, dated 2026-11-28, exported 2026-11-29 at revision 97 (chapters 04, 06, 09 and 14)',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (read in the vault: rust-courses/courses/rust-design-patterns/source/twelve-patterns-script.md). Unpublished draft. The script holds narration and frame descriptions, no code files; it records that its excerpts compiled on rustc 1.97.0. Supports: what chapters 04 Commands, 06 Builders, 09 Strategy and 14 Adapters do, their ledes, and what each chapter says its check proves and does not prove.',
    ],
    'S21' => [
        'title' => 'cp12-adapters example crate (src/lib.rs, before/src/lib.rs, Cargo.toml, test-output.txt) with UNIT-12-ADAPTERS.md',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (read in the vault: rust-courses/courses/rust-design-patterns/examples/cp12-adapters). Not re-run in this session; test-output.txt records 7 passed and UNIT-12-ADAPTERS.md records rustc 1.100.0 with ureq pinned at 2.12.1. Supports: trait ReportSink, WebhookSink, CommandSink, ReportError, close_window, and the before version on_window_close.',
    ],
    'S22' => [
        'title' => 'Mary Perry, "Cleverness Is a Loan" pricing sheet: sifrious/clever @b5939c352f3a1075d4158c86f2ce38832db7c37a, app/Modules/PricingSheet/Domain/PricingSheetContent.php',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (read in the local checkout). Supports: the SEAM, PAYS WHEN and CHARGES WHEN text of the "Actions" (L26–32), "Event-driven" (L74–80) and "Hexagonal" (L106–112) entries.',
    ],
    'S23' => [
        'title' => 'mary.win site repository, branch prod @893869c12a48f172c30460a9e199a2390c4c08a0 (this site\'s own code; files read with git show)',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (read in a clone cut from prod; AnalyzerBindingTest.php was run there with Pest on PHP 8.3.6, 3 passed). Supports: one singleton binding that returns NullCodeAnalyzer or HttpCodeAnalyzer by config; the CodeAnalyzer contract; the controller constructor that asks for it.',
    ],
    'S24' => [
        'title' => 'Mary Perry, "Design Patterns in NativePHP", talk page on mary.win (resources/views/talks/nativephp-patterns.blade.php), pattern 04 "Command" and its claims-table row',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (read in the site repository). The NativePHP documentation pages the row links to were not opened in this session. Supports: the talk page\'s claim that a press handler is registered and replaced with a stable callback ID, and its figure caption.',
    ],
    'S25' => [
        'title' => 'Eric Freeman and Elisabeth Robson, "Head First Design Patterns"',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (read as chapter and term notes in the vault, thoughts/Books/Head First Design Patterns; the book text itself was not opened). Supports: chapter titles and the running examples named on these pages (SimUDuck, WeatherData, PizzaStore, RemoteControl, the home theater facade, the diner menu iterator, the Hollywood Principle).',
    ],
    'S27' => [
        'title' => 'Martin Fowler, "Inversion of Control Containers and the Dependency Injection pattern", 23 January 2004',
        'url' => 'https://martinfowler.com/articles/injection.html',
        'fetched' => '2026-11-29',
        'note' => 'Page fetched; text returned by an extraction tool. Supports: inversion of control as a common characteristic of frameworks; the name Dependency Injection; constructor, setter and interface injection; Service Locator as the alternative.',
    ],
    'S28' => [
        'title' => 'PHP Manual, "The IteratorAggregate interface"',
        'url' => 'https://www.php.net/manual/en/class.iteratoraggregate.php',
        'fetched' => '2026-11-29',
        'note' => 'Page fetched; text returned by an extraction tool. Supports: IteratorAggregate extends Traversable and declares getIterator(): Traversable; described as an interface to create an external iterator.',
    ],
    'S29' => [
        'title' => 'Rust standard library documentation, std::process::Command',
        'url' => 'https://doc.rust-lang.org/std/process/struct.Command.html',
        'fetched' => '2026-11-29',
        'note' => 'Page fetched; text returned by an extraction tool. Supports: Command described as a process builder; arg(), args() and current_dir() take &mut self and return &mut Command; spawn(), status() and output() take &mut self.',
    ],
    'S30' => [
        'title' => 'Rust API Guidelines, "Type safety" (C-NEWTYPE, C-CUSTOM-TYPE, C-BUILDER)',
        'url' => 'https://rust-lang.github.io/api-guidelines/type-safety.html',
        'fetched' => '2026-11-29',
        'note' => 'Page fetched; text returned by an extraction tool. Supports: the guideline C-BUILDER; non-consuming builders, with std::process::Command as the example, and consuming builders.',
    ],
];
