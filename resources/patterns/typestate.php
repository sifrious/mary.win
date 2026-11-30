<?php

return [
    'slug' => 'typestate',
    'name' => 'Typestate',
    'family' => 'rust-idiom',
    'lineage' => 'Rust idiom, not Gang of Four',
    'aka' => ['States as types', 'Type-state'],
    'lede' => 'Make ordering part of the API.',
    'scope' => <<<'TXT'
This page covers one use of typestate: a value that must pass through `validate()` before `start()` exists for it. It leaves out the generic form (one struct with a state type parameter) and the stored enum, which has its own page. It assumes you know that passing a value in Rust moves it.
TXT,
    'scene' => <<<'TXT'
The `Task` struct had a public field named `is_validated`, and `start_task` consulted it. It did so inside a spawned thread, after taking the lock, and when the field was `false` it returned, the way a screen door swings shut behind whoever came through. It sent nothing back. Any code holding a task could write `true` into the field, and the field kept no record of who had. A caller started a draft, received no error, and waited on a task that was not running.
TXT,
    'body' => [
        <<<'TXT'
A rule about order often lives in a flag, and the flag is only as good as everyone's memory. Validate first, then start; nothing stops a caller from doing it the other way round. There's a way to put the order into the list of methods instead. Take a look at Example 1.
TXT,
        <<<'TXT'
Then make the mistake on purpose. Example 2 is the compiler's answer to calling `start()` on a draft.
TXT,
        <<<'TXT'
You can also hold state two other ways, and the script sets all three side by side. A state object, the Gang of Four State pattern, keeps behaviour behind a `Box<dyn State>`; the script reports that `start()` on a draft compiled there and did nothing. A stored enum keeps one type with many run-time values, which a list of tasks needs. The Rust book walks from the first to the second under the heading "Encoding States and Behavior as Types" (Example 3).
TXT,
        <<<'TXT'
Cliff Biffle's 2019 write-up describes typestate as "an API design pattern that encodes information about an object's run-time state" in its compile-time type. It is a Rust idiom built on moves. It is not a Gang of Four pattern, though it answers the question State answers.
TXT,
        <<<'TXT'
The Laravel instinct the script pairs with it is a workflow guard, a state machine that checks `can()` before `apply()`, or a `status` column set by whoever saves the row. Both check when you ask. Typestate checks when you write the call.
TXT,
        <<<'TXT'
If you're unsure whether a lifecycle deserves this, I'd use typestate when one value moves through a few fixed steps in one stretch of code, and a stored enum when many values in different states have to sit in the same `Vec`.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'Stop 3 of 7, Validate and decide · chapter 07 · pattern 5 of 12',
            'said' => <<<'TXT'
The stop's question is "Is it allowed to start, and who decides?" The script starts from an `is_validated` flag checked late and silently, pairs it with a Laravel workflow guard and a status column, compares three ways to hold state, and shows `draft.start()` stopping at E0599. By the script's own account the check proves `start()` can't be called on a draft through this API, and does not prove that permissions or files are unchanged since validation.
TXT,
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'Validation consumes the draft; start lives on ReadyTask',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 07, frame 07.5 · rustcheck/typestate/src/lib.rs L24–36 · cargo test on rustc 1.97.0, 2026-11-29: 2 passed',
            'language' => 'rust',
            'code' => <<<'CODE'
    pub fn validate(self) -> Result<ReadyTask, ValidationError> {
        if self.command.is_empty() {
            return Err(ValidationError);
        }
        Ok(ReadyTask { command: self.command })
    }
}

impl ReadyTask {
    pub fn start(self) -> RunningTask {
        RunningTask { command: self.command }
    }
}

CODE,
            'walkthrough' => <<<'TXT'
`validate` is a method on `DraftTask`, and it takes `self`, not `&self`, so calling it moves the draft in. An empty command returns `Err(ValidationError)`; anything else returns a `ReadyTask` built from the draft's command. `start` is defined on `ReadyTask` only. The `command` field is private on both structs, so code outside the module can't write `ReadyTask { .. }` and skip the check.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'A draft has no start() to call',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'rustcheck/typestate/fail/e0599.rs · rustc 1.97.0 --edition 2021, 2026-11-29 · first eight lines of the compiler\'s output',
            'language' => 'text',
            'code' => <<<'CODE'
error[E0599]: no method named `start` found for struct `DraftTask` in the current scope
  --> typestate/fail/e0599.rs:23:25
   |
 1 | struct DraftTask {
   | ---------------- method `start` not found for this struct
...
23 |     let running = draft.start();
   |                         ^^^^^ method not found in `DraftTask`

CODE,
            'walkthrough' => <<<'TXT'
rustc points at the call on line 23 and back at the struct on line 1. The mistake that returned silently in the scene is now a compile error. The file is a standalone program written for this page, not the script's `e0599.rs`.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'The Rust book\'s blog post, each state its own type',
            'origin' => 'book',
            'class' => 'documented',
            'locator' => 'The Rust Programming Language · ch. 18.3 · "Encoding States and Behavior as Types"',
            'language' => 'rust',
            'code' => null,
            'walkthrough' => <<<'TXT'
In the book's second version of its blog example, `DraftPost::request_review(self)` returns a `PendingReviewPost`. The draft type has no method that returns content, so asking a draft for its content does not compile.
TXT,
            'source' => 'S14',
        ],
    ],
    'turn' => <<<'TXT'
So a draft can't start, and the diagram has no arrow to check. Ask what a `ReadyTask` knows. It knows that at one moment its command was not empty. It was validated then; `start()` runs now. Between the two a file the command names can be deleted and a permission revoked, and the type will still read `ReadyTask`. What did validation look at that can change? Where, at the operation, do you look again? And when `validate` fails it takes the draft with it. Did you want the draft back?
TXT,
    'testing' => <<<'TXT'
These ran for this page on rustc 1.97.0. The compile-fail file in Example 2 stops at E0599. A second file calls `validate()` twice on one draft and stops at E0382, use of moved value, which shows the draft is consumed. Two unit tests cover the run-time half: a non-empty command reaches `RunningTask`, and an empty one returns `Err(ValidationError)`. What this proves is that `start()` can't be called on a draft through this API. What it doesn't prove is that files or permissions are unchanged since validation. Check those at the operation boundary.
TXT,
    'tldr' => <<<'TXT'
Typestate gives each stage its own type and puts each method on the stage where it is allowed, with transitions that take `self`. `start()` on a `DraftTask` does not compile. Anything that can change after validation still needs a check when the operation runs.
TXT,
    'related' => ['enums', 'newtype', 'builder', 'functional-core'],
    'bibliography' => [
        ['source' => 'S14', 'locator' => 'ch. 18.3, "Encoding States and Behavior as Types"'],
        ['source' => 'S67', 'locator' => 'whole post'],
        ['source' => 'S78', 'locator' => 'ch. 10, section "The TypeState pattern"; ch. 11, section "Generics as type classes: revisiting TypeState"; ch. 8, section "State pattern" (titles only)'],
        ['source' => 'S20', 'locator' => 'ch 07, frames 07.1–07.10'],
        ['source' => 'S75', 'locator' => 'rustcheck/typestate: src/lib.rs, fail/e0599.rs, fail/e0382.rs'],
    ],
    'unverified' => [
        'The script badges its excerpts as verified on rustc 1.97.0, but its code files were not available. The Rust here is a reconstruction from the script\'s frame descriptions, compiled and run for this page.',
        'The state-object version (`Box<dyn State>`) was not built for this page. That `start()` on a draft compiles there and does nothing is the script\'s report.',
        'No Laravel workflow or state-machine package was opened. The `can()` and `apply()` pairing is the script\'s, and laravel/framework has no file for it to point at.',
        'The Gang of Four State pattern is named, not cited; the book was not re-read for this page.',
        '"Design Patterns and Best Practices in Rust" is listed by section title from the vault notes; its text was not read.',
    ],
];
