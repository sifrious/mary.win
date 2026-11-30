<?php

return [
    'slug' => 'typed-results',
    'name' => 'Typed Results',
    'family' => 'rust-idiom',
    'lineage' => 'Rust idiom, not Gang of Four',
    'aka' => ['Result instead of exceptions', 'Error enum'],
    'lede' => 'Keep the meaning of a failure until the display boundary.',
    'scope' => <<<'TXT'
This page covers failures a caller is expected to act on, returned as `Result<Output, StartError>` with one enum variant per response. It leaves out panics for real bugs, error-reporting crates, and the `From` conversions that make `?` convenient. It assumes you have caught an exception by class in PHP.
TXT,
    'scene' => <<<'TXT'
`start_task` held three calls to `unwrap()`. The first sat on the config load, the second on the lock, the third on the task lookup, and each treated failure as something that happened to other functions. Two of the three ran inside a spawned thread. When a caller passed an ID that matched no task, the lookup returned `None`, the third `unwrap()` panicked, and the thread ended. The caller, on its own thread, received nothing: no `Busy`, no `PermissionDenied`, no value of any kind.
TXT,
    'body' => [
        <<<'TXT'
A caller often has to do something different for each way a call can fail, and what it gets is a message to parse, or a panic it never hears about. A failure can be a value with a name instead. Take a look at Example 1.
TXT,
        <<<'TXT'
Example 2 is where the names get assigned, inside `Runner::start`.
TXT,
        <<<'TXT'
`Result<T, E>` is itself a two-variant enum in the standard library, `Ok(T)` and `Err(E)`. The compiler also notices when one is thrown away. Take a look at Example 3, a warning rustc printed for a call whose result nobody read.
TXT,
        <<<'TXT'
You already split failures this way in Laravel. A failed validation becomes a `ValidationException` whose `$status` is 422 (Example 4), and the exception handler's `invalidJson()` returns the message and an `errors` array at that status. A quota error is a different class and gets caught differently. The script pairs the validation response with `Result<T, E>` and the domain exception with the error enum.
TXT,
        <<<'TXT'
This site's word game does it without exceptions. Example 5 is `MoveResult`, whose constructor is private. Its two named constructors are the only ways to make one, and `lost()` can't be called without a `LossReason`.
TXT,
        <<<'TXT'
Typed results are a Rust idiom the language builds in, not a Gang of Four pattern. If you're unsure how many variants an error enum needs, I'd add one only when some caller would respond to it differently.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'Stop 4 of 7, Start · chapter 10 · pattern 8 of 12',
            'said' => <<<'TXT'
The stop's question is "Where can I replace it, and what changes when it fails?" The script starts from three `unwrap()` calls, two of them in a thread whose panic the caller never hears, pairs the fix with Laravel's validation response and domain exceptions, and introduces `StartError`. Its check is a test in which a fake returns `PermissionDenied`. By the script's own account that proves a caller can't confuse `Busy` with `PermissionDenied`, and does not prove which failures are worth retrying.
TXT,
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'Three failures a caller acts on',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 10, frame 10.4 · rustcheck/typed-results/src/lib.rs L14–19 · cargo test on rustc 1.97.0, 2026-11-29: 2 passed',
            'language' => 'rust',
            'code' => <<<'CODE'
#[derive(Debug, PartialEq)]
pub enum StartError {
    InvalidTask,
    PermissionDenied,
    Busy,
}

CODE,
            'walkthrough' => <<<'TXT'
`StartError` has three variants. It derives `Debug` and `PartialEq` so a test can compare one. It is `pub`, so each variant is a promise to whoever calls `start`; adding a fourth later tells every caller.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'The executor\'s failure keeps its meaning',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 10, frame 10.4 · rustcheck/typed-results/src/lib.rs L40–44',
            'language' => 'rust',
            'code' => <<<'CODE'
        let result = match self.executor.execute(command) {
            Ok(output) => Ok(output),
            Err(RunError::PermissionDenied) => Err(StartError::PermissionDenied),
            Err(RunError::Failed(_)) => Err(StartError::InvalidTask),
        };

CODE,
            'walkthrough' => <<<'TXT'
`start` matches on what the executor returned. `Ok` passes through. `RunError::PermissionDenied` comes out as `StartError::PermissionDenied`, so nobody turned it into a sentence on the way. `Busy` is produced earlier in the same function, before the executor is called. The last arm files every other executor failure under `InvalidTask`; the turn below comes back to that.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'rustc notices a Result nobody read',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'rustcheck/typed-results/src/bin/ignored.rs · cargo build on rustc 1.97.0, 2026-11-29 · first seven lines of the warning',
            'language' => 'text',
            'code' => <<<'CODE'
warning: unused `Result` that must be used
 --> src/bin/ignored.rs:5:5
  |
5 |     runner.start("cargo test");
  |     ^^^^^^^^^^^^^^^^^^^^^^^^^^
  |
  = note: this `Result` may be an `Err` variant, which should be handled

CODE,
            'walkthrough' => <<<'TXT'
The binary calls `runner.start(...)` and ends the statement. It builds, with this warning. A warning is not an error: the program still compiles and still drops the failure.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'Laravel\'s validation failure carries its status',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Validation/ValidationException.php L25–30',
            'language' => 'php',
            'code' => <<<'CODE'
    /**
     * The status code to use for the response.
     *
     * @var int
     */
    public $status = 422;

CODE,
            'walkthrough' => <<<'TXT'
The exception class holds the status as a public property. `Foundation/Exceptions/Handler.php` L910–916 reads it when it builds the JSON response.
TXT,
            'source' => 'S2',
        ],
        [
            'caption' => 'A PHP result with two named constructors',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · packages/four-letter-words/src/Core/MoveResult.php L21–29',
            'language' => 'php',
            'code' => <<<'CODE'
    public static function accepted(Chain $chain): self
    {
        return new self(true, $chain, null);
    }

    public static function lost(LossReason $reason, Chain $chain): self
    {
        return new self(false, $chain, $reason);
    }

CODE,
            'walkthrough' => <<<'TXT'
`accepted()` builds a result with no reason. `lost()` requires a `LossReason`, a backed enum with three cases. The constructor at L14 is private, so these two are the whole surface. The class's docblock describes it as "A value, not an effect".
TXT,
            'source' => 'S23',
        ],
    ],
    'turn' => <<<'TXT'
So `Busy` and `PermissionDenied` can't be confused, and the caller never parses a sentence. Ask what the enum decided for you. It decided nothing. The `?` operator passes an error up to the caller; it doesn't choose a response. Is `Busy` worth another try in a second? Is `PermissionDenied` a loop, or a person? And look again at the last arm of Example 2, where a failed run is filed under `InvalidTask`. Is that true of a full disk? Would showing the form again help?
TXT,
    'testing' => <<<'TXT'
`caller_gets_permission_denied_from_a_fake` hands the `Runner` a fake executor that returns `Err(RunError::PermissionDenied)` and asserts that the caller receives `Err(StartError::PermissionDenied)`. Point the middle arm of Example 2 at `Busy` and the assertion fails. Two tests passed for this page on rustc 1.97.0, and no process ran. What that proves is that a caller can't confuse `Busy` with `PermissionDenied`. What it doesn't prove is which failures are worth retrying. The enum names them; the caller decides.
TXT,
    'tldr' => <<<'TXT'
A typed result returns failure as a value: `Result<Output, StartError>`, with one variant for each thing a caller might do next. The meaning survives until someone has to display it. Naming a failure does not choose the response to it.
TXT,
    'related' => ['enums', 'functional-core', 'strategy', 'newtype'],
    'bibliography' => [
        ['source' => 'S62', 'locator' => 'enum Result, declaration and summary'],
        ['source' => 'S14', 'locator' => 'ch. 9.2, "Recoverable Errors with Result"'],
        ['source' => 'S76', 'locator' => 'ch. 7, "Error Handling": sections "Panic" and "Result" (titles only)'],
        ['source' => 'S77', 'locator' => 'ch. 4, "Error Handling": sections "Enumeration" and "Opaque Errors" (titles only)'],
        ['source' => 'S78', 'locator' => 'ch. 12, section "The Result and Option patterns" (title only)'],
        ['source' => 'S79', 'locator' => 'ch. 2, section 2.5 "Enums and error handling" (title only)'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Validation/ValidationException.php L9–30; src/Illuminate/Foundation/Exceptions/Handler.php L910–916'],
        ['source' => 'S23', 'locator' => 'packages/four-letter-words/src/Core/MoveResult.php L7–29'],
        ['source' => 'S20', 'locator' => 'ch 10, frames 10.1–10.9'],
        ['source' => 'S75', 'locator' => 'rustcheck/typed-results: src/lib.rs, src/bin/ignored.rs'],
    ],
    'unverified' => [
        'The script badges its excerpts as verified on rustc 1.97.0, but its code files were not available. The Rust here is a reconstruction from the script\'s frame descriptions, compiled and run for this page. In the reconstruction `start` takes a `&str` command; the script\'s takes a draft task.',
        'The scene retells the script\'s account of its generated starting code. The panic in the spawned thread was not reproduced.',
        'The fetched std page for `Result` did not show a `must_use` attribute. The warning in Example 3 is what rustc 1.97.0 printed, and is the only evidence offered here.',
        'The four books are listed by chapter and section title from the vault notes; their text was not read.',
        'No Laravel request was sent for this page; the 422 status is read from the source, not observed in a response.',
    ],
];
