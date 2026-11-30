<?php

// Sources for the pattern pages. Ids are unique across every file in this folder.
// Merged 2026-11-29: S26 into S49, S58 into S22, S59 and S73 into S23, S60 into S30, S74 into S20.

return [
    'S61' => [
        'title' => 'Rust standard library documentation, std::ops::Drop (std 1.100.1)',
        'url' => 'https://doc.rust-lang.org/std/ops/trait.Drop.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: fn drop(&mut self); a value is commonly dropped when it goes out of scope; locals drop in reverse order; drop cannot be called explicitly (E0040), mem::drop can; a panic inside drop during unwinding will likely abort.',
    ],
    'S62' => [
        'title' => 'Rust standard library documentation, std::result::Result (std 1.100.1)',
        'url' => 'https://doc.rust-lang.org/std/result/enum.Result.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: pub enum Result<T, E> { Ok(T), Err(E) }; a type that represents either success or failure. The page as fetched did not show the must_use attribute; that behaviour was observed from rustc 1.97.0 instead (S75).',
    ],
    'S63' => [
        'title' => 'tokio 1.54.1 documentation, tokio::sync::mpsc and mpsc::Sender',
        'url' => 'https://docs.rs/tokio/latest/tokio/sync/mpsc/index.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: multi-producer, single-consumer channel, bounded and unbounded; send waits when a bounded channel is full; try_send returns at once with TrySendError::Full or ::Closed. The module page does not describe the actor pattern. Sender page: https://docs.rs/tokio/latest/tokio/sync/mpsc/struct.Sender.html.',
    ],
    'S64' => [
        'title' => 'tokio 1.54.1 documentation, tokio::sync::oneshot',
        'url' => 'https://docs.rs/tokio/latest/tokio/sync/oneshot/index.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: a one-shot channel sends a single message between asynchronous tasks; a receiver whose sender was dropped gets RecvError; the page shows the receiver used inside tokio::select!.',
    ],
    'S65' => [
        'title' => 'Tokio tutorial, "Channels"',
        'url' => 'https://tokio.rs/tokio/tutorial/channels',
        'fetched' => '2026-11-29',
        'note' => 'Supports: a manager task owns the client and receives commands over mpsc, replying on a oneshot carried in each command; advises a bounded capacity. The page does not use the word "actor".',
    ],
    'S66' => [
        'title' => 'Mark Seemann, "Composition Root", 2011-07-28',
        'url' => 'https://blog.ploeh.dk/2011/07/28/CompositionRoot/',
        'fetched' => '2026-11-29',
        'note' => 'Supports: the term Composition Root; a preferably unique location where modules are composed; placed as close as possible to the application entry point.',
    ],
    'S67' => [
        'title' => 'Cliff L. Biffle, "The Typestate Pattern in Rust", 2019-06-05',
        'url' => 'https://cliffle.com/blog/rust-typestate/',
        'fetched' => '2026-11-29',
        'note' => 'Supports: typestate as an API design pattern that encodes run-time state in the compile-time type; transitions take the value by move and return the next type. The post gives no history of the term.',
    ],
    'S68' => [
        'title' => 'Destroy All Software, "Functional Core, Imperative Shell" (screencast catalog page), 2012-07-12',
        'url' => 'https://www.destroyallsoftware.com/screencasts/catalog/functional-core-imperative-shell',
        'fetched' => '2026-11-29',
        'note' => 'Supports: the name; a purely functional core with an imperative shell that does stdin, stdout, database and network; the core tested mostly without test doubles. Only the catalog description was read, not the screencast.',
    ],
    'S69' => [
        'title' => 'Alice Ryhl, "Actors with Tokio", 2021-02-13 (revised 2023-02-12)',
        'url' => 'https://ryhl.io/blog/actors-with-tokio/',
        'fetched' => '2026-11-29',
        'note' => 'Supports: an actor split into a task and a handle; messages over mpsc, replies over oneshot; use a bounded channel; the task loop ends when recv() returns None after all senders are dropped.',
    ],
    'S70' => [
        'title' => 'cppreference.com, "RAII"',
        'url' => 'https://en.cppreference.com/w/cpp/language/raii',
        'fetched' => '2026-11-29',
        'note' => 'Supports: Resource Acquisition Is Initialization described as a C++ programming technique binding a resource to an object lifetime; also called Scope-Bound Resource Management.',
    ],
    'S71' => [
        'title' => 'Rust By Example, "RAII"',
        'url' => 'https://doc.rust-lang.org/rust-by-example/scope/raii.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: Rust enforces RAII; the destructor is provided through the Drop trait and runs when the resource goes out of scope.',
    ],
    'S72' => [
        'title' => 'PHP Manual, "Backed enumerations"',
        'url' => 'https://www.php.net/manual/en/language.enumerations.backed.php',
        'fetched' => '2026-11-29',
        'note' => 'Supports: a backed enum is backed by int or string, one type per enum; from() throws ValueError on no match; tryFrom() returns null. The page does not state the PHP version that introduced enumerations.',
    ],
    'S75' => [
        'title' => 'Check crates written for these pages, compiled and run 2026-11-29 on rustc 1.97.0 (2d8144b78 2026-07-07), cargo 1.97.0, tokio 1.54.1',
        'url' => null,
        'fetched' => '2026-11-29',
        'note' => 'name-only (not in a repository; cloud workspace path rustcheck/{slug}/). Reconstructions from the script\'s frame descriptions. Supports: every Rust excerpt, test result and compiler error printed on the eight Group C pages.',
    ],
    'S76' => [
        'title' => '"Programming Rust", 3rd edition',
        'url' => null,
        'fetched' => null,
        'note' => 'name-only. Chapter and section titles confirmed in the vault notes; the text was not read in this session. Cited by title as it appears in the vault; authors and publisher were not checked.',
    ],
    'S77' => [
        'title' => '"Rust for Rustaceans"',
        'url' => null,
        'fetched' => null,
        'note' => 'name-only. Chapter and section titles confirmed in the vault notes; the text was not read in this session. Cited by title as it appears in the vault; author and publisher were not checked.',
    ],
    'S78' => [
        'title' => '"Design Patterns and Best Practices in Rust"',
        'url' => null,
        'fetched' => null,
        'note' => 'name-only. Chapter and section titles confirmed in the vault notes; the text was not read in this session.',
    ],
    'S79' => [
        'title' => '"Refactoring to Rust"',
        'url' => null,
        'fetched' => null,
        'note' => 'name-only. Chapter 2 section title "Enums and error handling" confirmed in the vault notes; the text was not read in this session.',
    ],
    'S80' => [
        'title' => '"Functional Design: Principles, Patterns, and Practices"',
        'url' => null,
        'fetched' => null,
        'note' => 'name-only. Part titles confirmed in the vault notes (Part I Functional Basics, section "Immutability"; Part IV Functional Pragmatics); the text was not read in this session.',
    ],
    'S81' => [
        'title' => '"Clean Architecture: A Craftsman\'s Guide to Software Structure and Design"',
        'url' => null,
        'fetched' => null,
        'note' => 'name-only. Chapter titles confirmed in the vault notes (ch. 23 Presenters and Humble Objects; ch. 26 The Main Component); the text was not read in this session.',
    ],
    'S82' => [
        'title' => 'Rust standard library documentation, std::process::exit',
        'url' => 'https://doc.rust-lang.org/std/process/fn.exit.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: when exit is called, no destructors on the current stack or any other thread\'s stack are run.',
    ],
];
