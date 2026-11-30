<?php

return [
    'slug' => 'newtype',
    'name' => 'Newtype',
    'family' => 'rust-idiom',
    'lineage' => 'Rust idiom, not Gang of Four',
    'aka' => ['Wrapper type', 'C-NEWTYPE'],
    'lede' => 'Give distinct concepts distinct types.',
    'scope' => <<<'TXT'
This page covers the newtype used for one job: keeping two values with the same representation from being passed in each other's place. It leaves out the other use the Rust book gives the pattern, implementing an external trait on an external type, and it leaves out builders, which handle the rest of a long argument list. It assumes you can read a Rust struct definition.
TXT,
    'scene' => <<<'TXT'
`start_task` took two arguments of type `String` and named them `task_id` and `project_id`. It considered the names sufficient. The caller in `main` passed `molly` first and `t-42` second, and the compiler, which reads types and does not read parameter names, raised no objection. The program ran. In a background thread a lookup for a task called `molly` came back `None`, and the `unwrap()` on the next line panicked.
TXT,
    'body' => [
        <<<'TXT'
Two values can share a representation and nothing else. A task ID and a project ID are both strings, and a function that takes one of each will accept them in either order. Thankfully, a struct with one field is enough to tell them apart. Take a look at Example 1.
TXT,
        <<<'TXT'
Now the swap has somewhere to fail. Take a look at Example 2, which is what rustc printed when `cancel`, a function that takes a `TaskId`, was handed a `ProjectId`.
TXT,
        <<<'TXT'
It has to be a struct. A type alias (`type TaskId = String;`) keeps the identity of `String`: the same swapped call written against two aliases compiled for this page and printed `cancelled molly`. The Rust book says as much about its own `Kilometers` alias, which "is not a separate, new type."
TXT,
        <<<'TXT'
The Rust API Guidelines file this under C-NEWTYPE (Example 5). It is a language idiom, and it is not one of the Gang of Four patterns.
TXT,
        <<<'TXT'
In PHP the same instinct is a value object. Example 3 is `Word::of()` from this site's four-letter-words package, the one public way to get a `Word`. The script pairs the newtype with a value object, and the checked constructor with an Eloquent custom cast: the `CastsAttributes` contract, whose `get()` turns a stored column into your type (Example 4).
TXT,
        <<<'TXT'
If you're unsure which strings deserve a type of their own, I'd start with identifiers that travel through the same signatures side by side. Those are the ones a caller can swap.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'Stop 2 of 7, Submit · chapter 05 · pattern 3 of 12',
            'said' => <<<'TXT'
The stop's question is "What, exactly, is being asked for?" The script starts from a call that passes the two IDs swapped, compiles, and panics at run time. It pairs the newtype with a Laravel value object and the checked constructor with a custom cast, then shows the swap stopping at E0308. By the script's own account the check proves a `ProjectId` can't be passed where a `TaskId` is expected, and does not prove the ID exists or belongs to the caller.
TXT,
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'Two IDs, two types, one checked constructor',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 05, frame 05.4 · rustcheck/newtype/src/lib.rs L1–13 · cargo test on rustc 1.97.0, 2026-11-29: 1 passed',
            'language' => 'rust',
            'code' => <<<'CODE'
#[derive(Debug, Clone, PartialEq, Eq, Hash)]
pub struct TaskId(String);

#[derive(Debug, Clone, PartialEq, Eq, Hash)]
pub struct ProjectId(String);

impl TaskId {
    pub fn new(raw: &str) -> Option<Self> {
        if raw.is_empty() {
            return None;
        }
        Some(Self(raw.to_string()))
    }

CODE,
            'walkthrough' => <<<'TXT'
`TaskId` and `ProjectId` are tuple structs with one `String` field each. The derive list lets them be cloned, compared and used as map keys. The field has no `pub`, so outside this module the way to get a `TaskId` is `TaskId::new`, which returns `None` for an empty string. That is the checked constructor: the local rule lives in one function.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'The swapped call stops at E0308',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'rustcheck/newtype/fail/e0308.rs · rustc 1.97.0 --edition 2021, 2026-11-29 · first seven lines of the compiler\'s output',
            'language' => 'text',
            'code' => <<<'CODE'
error[E0308]: mismatched types
  --> newtype/fail/e0308.rs:12:12
   |
12 |     cancel(project);
   |     ------ ^^^^^^^ expected `TaskId`, found `ProjectId`
   |     |
   |     arguments to this function are incorrect

CODE,
            'walkthrough' => <<<'TXT'
The error points at the argument and names both types: expected `TaskId`, found `ProjectId`. Nothing ran. The file is a standalone twelve-line program written for this page, not the script's `e0308.rs`.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'A PHP value object with one way in',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · packages/four-letter-words/src/Core/Word.php L25–36',
            'language' => 'php',
            'code' => <<<'CODE'
    public static function of(string $raw): self
    {
        $normalised = strtoupper(trim($raw));

        if (preg_match('/^[A-Z]{' . self::LENGTH . '}$/', $normalised) !== 1) {
            throw new InvalidArgumentException(
                sprintf('A word must be exactly %d letters; got "%s".', self::LENGTH, $raw)
            );
        }

        return new self($normalised);
    }

CODE,
            'walkthrough' => <<<'TXT'
`Word::of()` trims and uppercases the input, then throws unless it is exactly four ASCII letters. The constructor at L21 is private, so every `Word` in the program came through this check. Where `TaskId::new` returns an `Option`, this one throws.
TXT,
            'source' => 'S23',
        ],
        [
            'caption' => 'The cast contract Eloquent calls on the way in',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Contracts/Database/Eloquent/CastsAttributes.php L22',
            'language' => 'php',
            'code' => <<<'CODE'
    public function get(Model $model, string $key, mixed $value, array $attributes);

CODE,
            'walkthrough' => <<<'TXT'
`CastsAttributes::get()` receives the raw column value and returns whatever type you choose. The interface also declares `set()` at L33 for the trip back to the column.
TXT,
            'source' => 'S2',
        ],
        [
            'caption' => 'The guideline: C-NEWTYPE',
            'origin' => 'rust',
            'class' => 'documented',
            'locator' => 'Rust API Guidelines · Type safety · "Newtypes provide static distinctions (C-NEWTYPE)"',
            'language' => 'rust',
            'code' => null,
            'walkthrough' => <<<'TXT'
The guideline's own example wraps `f64` twice, as `Miles` and as `Kilometers`, so a function that expects one can't be given the other.
TXT,
            'source' => 'S30',
        ],
    ],
    'turn' => <<<'TXT'
So `cancel(project)` no longer compiles, and it is tempting to read `TaskId` in a signature as a statement about the task. Ask what `TaskId::new` looked at. It looked at one string and found it wasn't empty. `TaskId::new("molly")` succeeds. The type rules out passing a `ProjectId`; it does not rule out building a `TaskId` from the wrong string. Does a task with that ID exist? Does it belong to the person asking? Where in your code is that looked up?
TXT,
    'testing' => <<<'TXT'
Two checks ran for this page on rustc 1.97.0. The compile-fail file in Example 2 stops at E0308; the alias version of the same call builds and runs, so the failure comes from the struct. The unit test `an_empty_string_is_not_a_task_id` asserts that `TaskId::new("")` is `None`. What this proves is that a `ProjectId` can't be passed where a `TaskId` is expected. What it doesn't prove is that the ID exists or that it belongs to the caller. That is still an authorization check, and it still runs at the operation.
TXT,
    'tldr' => <<<'TXT'
A newtype is a one-field struct that gives a value its own type, so the compiler rejects a `ProjectId` where a `TaskId` belongs. A type alias doesn't do this. The type says nothing about whether the ID is real or whose it is.
TXT,
    'related' => ['builder', 'typestate', 'typed-results', 'enums'],
    'bibliography' => [
        ['source' => 'S30', 'locator' => 'Type safety, C-NEWTYPE'],
        ['source' => 'S14', 'locator' => 'ch. 20.2, "Implementing External Traits with the Newtype Pattern"; ch. 20.3, "Type Safety and Abstraction with the Newtype Pattern" and "Type Synonyms and Type Aliases" (20.3 fetched 2026-11-29)'],
        ['source' => 'S78', 'locator' => 'ch. 10, "Patterns That Leverage the Type System": sections "The NewType pattern" and "Parse, don\'t validate" (titles only)'],
        ['source' => 'S20', 'locator' => 'ch 05, frames 05.1–05.9'],
        ['source' => 'S75', 'locator' => 'rustcheck/newtype: src/lib.rs, fail/e0308.rs, fail/alias.rs'],
        ['source' => 'S23', 'locator' => 'packages/four-letter-words/src/Core/Word.php L17–36'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Contracts/Database/Eloquent/CastsAttributes.php L11–34'],
    ],
    'unverified' => [
        'The script badges its excerpts as verified on rustc 1.97.0, but its code files were not available. The Rust here is a reconstruction from the script\'s frame descriptions, compiled and run for this page.',
        'The scene retells the script\'s account of its generated starting code (the swapped call and the panic). That run was not reproduced.',
        '"Design Patterns and Best Practices in Rust" is listed by section title from the vault notes; its text was not read.',
        'No Eloquent cast was written or run for this page; Example 4 shows the contract only.',
    ],
];
