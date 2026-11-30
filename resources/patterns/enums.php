<?php

return [
    'slug' => 'enums',
    'name' => 'Enums',
    'family' => 'rust-idiom',
    'lineage' => 'Language feature used as a modelling idiom, not Gang of Four',
    'aka' => ['State enum', 'Backed enum (PHP)'],
    'lede' => 'Describe the permitted alternatives directly.',
    'scope' => <<<'TXT'
This page covers an enum used to hold one value's state: one type, a fixed list of variants, each carrying the data it needs, and a `match` with no catch-all arm. It shows the Rust form and the PHP backed enum beside it. It leaves out `Option`, enum methods and `#[non_exhaustive]`, and it leaves out who is allowed to change the state, which is the actors page. It assumes you have used a PHP enum or a set of class constants.
TXT,
    'scene' => <<<'TXT'
The `Task` struct kept four booleans the way a hallway keeps four light switches, any of which could be up. Two of them were `is_running` and `is_finished`, and the struct held that between them they said what the task was doing. `start_task` set `is_finished` to `true` when the work ended. It did not clear `is_running`. The third line the program printed was `running=true finished=true`.
TXT,
    'body' => [
        <<<'TXT'
One fact spread across several fields can disagree with itself. Four booleans allow sixteen combinations; this task has five states. Thankfully, the language has a type that lists the permitted alternatives and nothing else. Take a look at Example 1.
TXT,
        <<<'TXT'
Example 2 is `label`, the function that turns a state into the words on the screen. It names every variant, and it has no catch-all arm.
TXT,
        <<<'TXT'
The missing catch-all pays off the day a variant is added. Take a look at Example 3, which is what rustc printed for a copy of `label` written before `Cancelled` had an arm.
TXT,
        <<<'TXT'
PHP has the first half of this. Example 4 is `LossReason` from this site's four-letter-words package, a string-backed enum with three cases; its sibling `RejectReason` in the license-plates package has eleven. Each case has one string behind it. A Rust variant can hold fields of its own, and the Rust book's phrase for that is "different types and amounts of associated data."
TXT,
        <<<'TXT'
Eloquent will turn a column into a backed enum for you. Example 5 is the line that does it. The PHP manual says `from()` throws a `ValueError` when no case matches, so a column holding a value outside the list should fail at the cast. That last step is an inference from the two sources; it was not run.
TXT,
        <<<'TXT'
An enum is a language feature used as a modelling idiom; it is not a Gang of Four pattern. If you're unsure whether to write the wildcard arm, I'd leave it out wherever the `match` turns a state into something a person reads.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'Stop 5 of 7, Run and cancel · chapter 11 · pattern 9 of 12',
            'said' => <<<'TXT'
The stop's question is "What state is it in, and who can change it?" and enums take the first half. The script starts from a struct of flags that prints running and finished together, pairs the fix with PHP's backed enum and with boolean columns collapsing into one field, adds a `Cancelled` variant, and shows the old `match` stopping at E0004. By the script's own account the check proves the screen can't show running and finished at once, and does not prove that progress stays in range or that transitions happen in order.
TXT,
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'One state, with its own data',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 11, frame 11.4 · rustcheck/enums/src/lib.rs L1–8 · cargo test on rustc 1.97.0, 2026-11-29: 2 passed',
            'language' => 'rust',
            'code' => <<<'CODE'
#[derive(Debug, PartialEq)]
pub enum TaskState {
    Queued,
    Running { progress: u8 },
    Failed { message: String },
    Completed { output: String },
    Cancelled,
}

CODE,
            'walkthrough' => <<<'TXT'
`TaskState` has five variants. `Running` carries its progress, `Failed` its message and `Completed` its output, so a failure and its message are one value and you can't have one without the other. There is no variant for running and finished at once, so there is nothing to store and nothing to show.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'label() answers for every variant',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 11, frame 11.4 · rustcheck/enums/src/lib.rs L10–18',
            'language' => 'rust',
            'code' => <<<'CODE'
pub fn label(state: &TaskState) -> String {
    match state {
        TaskState::Queued => "queued".to_string(),
        TaskState::Running { progress } => format!("running {progress}%"),
        TaskState::Failed { message } => format!("failed: {message}"),
        TaskState::Completed { output } => format!("done: {output}"),
        TaskState::Cancelled => "cancelled".to_string(),
    }
}

CODE,
            'walkthrough' => <<<'TXT'
One arm per variant. The arms for `Running`, `Failed` and `Completed` bind the variant's field and use it in the text. No arm begins with `_`.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'A new variant sends you to the match',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'rustcheck/enums/fail/e0004.rs · rustc 1.97.0 --edition 2021, 2026-11-29 · first thirteen lines of the compiler\'s output',
            'language' => 'text',
            'code' => <<<'CODE'
error[E0004]: non-exhaustive patterns: `&TaskState::Cancelled` not covered
  --> enums/fail/e0004.rs:10:11
   |
10 |     match state {
   |           ^^^^^ pattern `&TaskState::Cancelled` not covered
   |
note: `TaskState` defined here
  --> enums/fail/e0004.rs:1:6
   |
 1 | enum TaskState {
   |      ^^^^^^^^^
...
 6 |     Cancelled,

CODE,
            'walkthrough' => <<<'TXT'
rustc points at the `match` on line 10 and back at line 6, where `Cancelled` is declared. Further down, its help text offers an arm ending in `todo!()`. The same file with a `_ =>` arm added built without an error and printed an empty label for `Cancelled`.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'A PHP backed enum: three cases, one string each',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · packages/four-letter-words/src/Core/LossReason.php L7–13',
            'language' => 'php',
            'code' => <<<'CODE'
/** Why a submitted word ended the run. */
enum LossReason: string
{
    case NotAWord = 'not_a_word';         // R4: not in the dictionary
    case NotOneChange = 'not_one_change'; // R5: changed other than exactly one letter
    case Repeat = 'repeat';               // R6: already played this run
}

CODE,
            'walkthrough' => <<<'TXT'
`LossReason` is backed by `string`. The Livewire component hands `$result->reason?->value` to the browser at `app/Livewire/Games/FourLetterWords.php` L59, so the string is what crosses the boundary. `packages/license-plates/src/Core/RejectReason.php` L11–24 has the same form with eleven cases.
TXT,
            'source' => 'S23',
        ],
        [
            'caption' => 'Eloquent builds the case from the column value',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Database/Eloquent/Concerns/HasAttributes.php L1327–1332',
            'language' => 'php',
            'code' => <<<'CODE'
    protected function getEnumCaseFromValue($enumClass, $value)
    {
        return is_subclass_of($enumClass, BackedEnum::class)
            ? $enumClass::from($value)
            : constant($enumClass.'::'.$value);
    }

CODE,
            'walkthrough' => <<<'TXT'
For a backed enum the method calls `from()` on the enum class with the stored value. For a unit enum it looks the case up by name with `constant()`.
TXT,
            'source' => 'S2',
        ],
    ],
    'turn' => <<<'TXT'
So the screen can't say running and finished at once, because there is no variant for it. Ask what the enum still lets through. `Running { progress: 250 }` is a `TaskState`; the crate behind Example 1 has a test that labels it `running 250%`, and that test passes. Nothing in the type says `Completed` can't be followed by `Queued`, either. Who is allowed to assign a new state? One function? One owner? Anyone holding the task?
TXT,
    'testing' => <<<'TXT'
These ran for this page on rustc 1.97.0. `every_state_has_a_label` asserts the text for all five variants. The compile-fail file in Example 3 stops at E0004 with `Cancelled` not covered, and the wildcard version of that file builds, which is the case against the wildcard. What this proves is that the screen can't show running and finished together. What it doesn't prove is that `progress` stays between 0 and 100, or that transitions happen in order. The API still has to restrict those.
TXT,
    'tldr' => <<<'TXT'
An enum lists the states that exist, and each variant carries its own data, so contradictory combinations have no representation. A `match` without a wildcard arm makes a new variant a compile error everywhere a state is shown. The type does not limit a field's range or the order of transitions.
TXT,
    'related' => ['typestate', 'typed-results', 'actors', 'newtype'],
    'bibliography' => [
        ['source' => 'S14', 'locator' => 'ch. 6.1, "Defining an Enum"; ch. 6.2, section "Matches Are Exhaustive" (fetched 2026-11-29)'],
        ['source' => 'S72', 'locator' => 'Backed enumerations: from() and tryFrom()'],
        ['source' => 'S76', 'locator' => 'ch. 10, "Enums and Patterns": sections "Enums", "Patterns" and "Public Enums and Compatibility" (titles only)'],
        ['source' => 'S78', 'locator' => 'ch. 2, section "Using enums where they don\'t make sense"; ch. 11, section "Pattern matching patterns" (titles only)'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Database/Eloquent/Concerns/HasAttributes.php L1327–1332'],
        ['source' => 'S23', 'locator' => 'packages/four-letter-words/src/Core/LossReason.php L7–13; packages/license-plates/src/Core/RejectReason.php L11–24; app/Livewire/Games/FourLetterWords.php L59'],
        ['source' => 'S20', 'locator' => 'ch 11, frames 11.1–11.9'],
        ['source' => 'S75', 'locator' => 'rustcheck/enums: src/lib.rs, fail/e0004.rs'],
    ],
    'unverified' => [
        'The script badges its excerpts as verified on rustc 1.97.0, but its code files were not available. The Rust here is a reconstruction from the script\'s frame descriptions, compiled and run for this page.',
        'The scene retells the script\'s account of its generated starting code and its printed line `running=true finished=true`. That run was not reproduced.',
        'The script dates PHP backed enums to PHP 8.1. The PHP manual page fetched for this page does not state the version, so this page doesn\'t either.',
        'The Eloquent enum cast was read at the pinned tag, not exercised against a database.',
        '"Programming Rust" and "Design Patterns and Best Practices in Rust" are listed by section title from the vault notes; their text was not read.',
    ],
];
