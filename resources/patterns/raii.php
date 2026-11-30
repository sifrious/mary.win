<?php

return [
    'slug' => 'raii',
    'name' => 'RAII and Shutdown',
    'family' => 'rust-idiom',
    'lineage' => 'C++ idiom built into Rust as Drop, not Gang of Four',
    'aka' => ['Resource Acquisition Is Initialization', 'Scope-Bound Resource Management', 'Guard value', 'Drop'],
    'lede' => 'Tie local cleanup to ownership. Await the rest.',
    'scope' => <<<'TXT'
This page covers two endings. The first is `Drop`: cleanup that runs when a value goes out of scope, on every return path. The second is an awaited `shutdown()` for work that is still running and has something to report. It leaves out `Drop` for memory and smart pointers, async cancellation in general, and operating-system signals. It assumes you have written a `finally` block.
TXT,
    'scene' => <<<'TXT'
`thread::spawn` returned a `JoinHandle`, and `start_task` let it go on the same line. With the handle gone the thread was detached, and the program held no value through which to wait for it. `start_task` considered the job launched and its own part finished. Then `main` returned. The process exited, and the thread stopped wherever it happened to be, which was either before `save_record` or after it.
TXT,
    'body' => [
        <<<'TXT'
Cleanup is usually one line. The hard part is running that line on every way out of the function, including the early return nobody tries by hand. Thankfully, Rust ties the line to a value. Take a look at Example 1, and then at Example 2, which uses it.
TXT,
        <<<'TXT'
`Drop` has limits, and the script is direct about them. `drop` is a plain synchronous function, so it can't await anything and can't hand back a report. It also doesn't run if the process ends first. A small binary that creates the guard and then calls `std::process::exit(0)` was run for this page and left its directory behind, which matches the standard library's note that on exit "no destructors on the current stack" are run.
TXT,
        <<<'TXT'
So work that is still running gets a second kind of ending, one you await. Take a look at Example 3.
TXT,
        <<<'TXT'
Laravel gave you both instincts already. `DB::transaction()` with a closure is the first: the framework wraps your callback in `try` and `catch`, so the rollback doesn't depend on you (Example 4). The queue worker is the second: a SIGTERM sets `$shouldQuit` at `Worker.php` L1018, and the daemon loop checks it after the job in hand, so the worker finishes and then stops (Example 5). The script names `horizon:terminate` for this half. Horizon was not opened for this page.
TXT,
        <<<'TXT'
RAII is a C++ idiom by origin (cppreference calls it "a C++ programming technique"), and Rust builds it into the language through the `Drop` trait (Example 6). It is not a Gang of Four pattern. The awaited shutdown is a protocol you write yourself.
TXT,
        <<<'TXT'
If you're unsure which ending a resource needs, I'd give it `Drop` when the cleanup is local and nobody needs to hear how it went, and an awaited `shutdown()` when someone is waiting for the answer.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'Stop 6 of 7, Close · chapter 13 · pattern 11 of 12',
            'said' => <<<'TXT'
The stop's question is "Who owns the work after the screen disappears?" and it is where the video's opening question gets its answer. The script starts from a dropped `JoinHandle`, pairs `Drop` with a `finally` block and `DB::transaction`, pairs the awaited `shutdown()` with `horizon:terminate`, and shows a `WorkspaceGuard` removing a temp directory on an early return. By the script's own account the check proves closing with work active returns a `ShutdownReport` naming the cancelled task, and does not prove that a dropped handle stopped the underlying process.
TXT,
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The guard\'s Drop removes the directory',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 13, frame 13.4 · rustcheck/raii/src/lib.rs L23–27 · cargo test on rustc 1.97.0, 2026-11-29: 4 passed',
            'language' => 'rust',
            'code' => <<<'CODE'
impl Drop for WorkspaceGuard {
    fn drop(&mut self) {
        let _ = fs::remove_dir_all(&self.path);
    }
}

CODE,
            'walkthrough' => <<<'TXT'
RAII stands for resource acquisition is initialization: a value represents owning a resource, and when the value goes away the cleanup runs. `WorkspaceGuard` owns a directory under the system temp folder, and its `drop` removes it. You don't call `drop` yourself. A file that writes `guard.drop()` stopped at E0040 when compiled for this page, and rustc suggested `drop(guard)`.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'One guard, two ways out',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 13, frame 13.4 · rustcheck/raii/src/lib.rs L35–43',
            'language' => 'rust',
            'code' => <<<'CODE'
pub fn check_in_workspace(name: &str, command: &str) -> Result<usize, CheckError> {
    let guard = WorkspaceGuard::create(name).map_err(|e| CheckError::Io(e.kind()))?;
    if command.starts_with("sudo") {
        return Err(CheckError::PermissionDenied);
    }
    let script = guard.path().join("run.sh");
    fs::write(&script, command).map_err(|e| CheckError::Io(e.kind()))?;
    Ok(command.len())
}

CODE,
            'walkthrough' => <<<'TXT'
The guard is created on the first line of the body. A command that starts with `sudo` returns `PermissionDenied` early, and the guard goes out of scope there. On the normal path the function writes a file into the directory and the guard goes out of scope at the closing brace. Neither path mentions cleanup.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'The awaited ending',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 13, frame 13.6 · rustcheck/raii/src/runner.rs L102–105 (the same file as the actors page)',
            'language' => 'rust',
            'code' => <<<'CODE'
    pub async fn shutdown(self) -> Result<ShutdownReport, JoinError> {
        drop(self.tx);
        self.owner.await
    }

CODE,
            'walkthrough' => <<<'TXT'
`shutdown` takes `self`. It drops the sender, and because `RunnerHandle` holds the only one, the channel closes and the owner's receive loop ends once the queued messages are handled. The owner then sends each job its stop signal, awaits each one, and returns a `ShutdownReport` with a `cancelled` list and a `completed` list. The script's sketch ends in `unwrap_or_default()` and the script flags it, since a panicked owner would yield an empty report. This reconstruction returns the `JoinError` to the caller.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'DB::transaction wraps your callback',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Database/Concerns/ManagesTransactions.php L34–47',
            'language' => 'php',
            'code' => <<<'CODE'
            try {
                $callbackResult = $callback($this);
            }

            // If we catch an exception we'll rollback this transaction and try again if we
            // are not out of attempts. If we are out of attempts we will just throw the
            // exception back out, and let the developer handle an uncaught exception.
            catch (Throwable $e) {
                $this->handleTransactionException(
                    $e, $currentAttempt, $attempts
                );

                continue;
            }

CODE,
            'walkthrough' => <<<'TXT'
`transaction()` runs the callback inside `try`. Any `Throwable` goes to `handleTransactionException()`, which calls `rollBack()` at L113 of the same file. The cleanup is attached to the call, not to each exit of your closure.
TXT,
            'source' => 'S2',
        ],
        [
            'caption' => 'The worker stops between jobs',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Queue/Worker.php L436–440',
            'language' => 'php',
            'code' => <<<'CODE'
    protected function stopIfNecessary(WorkerOptions $options, $lastRestart, $startTime = 0, $job = null)
    {
        return match (true) {
            $this->lostConnection => [static::EXIT_SUCCESS, WorkerStopReason::LostConnection],
            $this->shouldQuit => [static::EXIT_SUCCESS, WorkerStopReason::Interrupted],

CODE,
            'walkthrough' => <<<'TXT'
`daemon()` calls `stopIfNecessary()` at L309, after `runJob()` has returned. When `$shouldQuit` is set the worker stops with `WorkerStopReason::Interrupted`. The signal handler only sets a flag; the loop decides when to act on it.
TXT,
            'source' => 'S2',
        ],
        [
            'caption' => 'What std documents about Drop',
            'origin' => 'rust',
            'class' => 'documented',
            'locator' => 'Rust standard library · std::ops::Drop (std 1.100.1)',
            'language' => 'rust',
            'code' => null,
            'walkthrough' => <<<'TXT'
The trait has one method, `fn drop(&mut self)`. The page says local variables are dropped in reverse order, that `drop` can't be called explicitly (compiler error E0040), and that `mem::drop` is the function to use when you want a value gone early.
TXT,
            'source' => 'S61',
        ],
    ],
    'turn' => <<<'TXT'
So the directory is removed on every return path, and closing the window comes back with a report. Ask who owns what. `WorkspaceGuard` owns a directory. The owner task owns the jobs. `RunnerHandle` owns the only sender. Now drop the `RunnerHandle` without calling `shutdown()`. The compiler permits it. The sender closes, nothing awaits the owner, and no report reaches anyone. Did the job stop? The checks on this page can't tell you, because they only ever took the awaited path. Which path does your close handler take?
TXT,
    'testing' => <<<'TXT'
These ran for this page on rustc 1.97.0. `workspace_is_removed_on_every_return_path` calls `check_in_workspace` with `sudo make`, gets `PermissionDenied`, and asserts the directory no longer exists; then it does the same on the success path. It uses a real directory in the temp folder. With the `Drop` impl deleted, the test was run again and failed at the first of those assertions. `closing_the_window_with_work_active_reports_it` starts one job, awaits `shutdown()`, and finds that job's ID in `report.cancelled`. What this proves is that closing with work active returns a `ShutdownReport` that names the cancelled task. What it doesn't prove is that a dropped handle stopped the underlying work. That needs the awaited path.
TXT,
    'tldr' => <<<'TXT'
`Drop` runs local cleanup when a value goes out of scope, on every return path, and can't await or report. Work that is still running gets an awaited `shutdown()` that closes the mailbox, waits for each job and returns a report. Neither runs if the process is ended first.
TXT,
    'related' => ['actors', 'typestate', 'typed-results', 'composition-root'],
    'bibliography' => [
        ['source' => 'S61', 'locator' => 'trait Drop'],
        ['source' => 'S82', 'locator' => 'fn exit, note on destructors'],
        ['source' => 'S71', 'locator' => 'whole page'],
        ['source' => 'S70', 'locator' => 'first paragraph'],
        ['source' => 'S14', 'locator' => 'ch. 15.3, "Running Code on Cleanup with the Drop Trait" (fetched 2026-11-29)'],
        ['source' => 'S76', 'locator' => 'ch. 13, "Utility Traits": section "Drop"; ch. 20, "Asynchronous Programming": sections "Cancellation" and "Shutdown" (titles only)'],
        ['source' => 'S78', 'locator' => 'ch. 12, section "RAII patterns in Rust" (title only)'],
        ['source' => 'S64', 'locator' => 'module page (the stop signal each job holds)'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Database/Concerns/ManagesTransactions.php L26–47, L113; src/Illuminate/Queue/Worker.php L309, L436–440, L1011–1018'],
        ['source' => 'S20', 'locator' => 'ch 13, frames 13.1–13.10'],
        ['source' => 'S75', 'locator' => 'rustcheck/raii: src/lib.rs, src/runner.rs, src/bin/exit_skips_drop.rs, fail/e0040.rs'],
    ],
    'unverified' => [
        'The script badges its excerpts as verified on rustc 1.97.0, but its code files were not available. The Rust here is a reconstruction from the script\'s frame descriptions, compiled and run for this page. Its jobs sleep; they do not run a child process, so no test here shows a process being stopped.',
        'The scene retells the script\'s account of its generated starting code. The detached thread cut off at exit was not reproduced.',
        'Only `std::process::exit` was tried. Behaviour after an abort or a kill signal was not tested; the script says destructors do not run then.',
        'Dropping a `RunnerHandle` without `shutdown()` was not tested. The turn states what the code does by construction and leaves the question of the jobs open.',
        'laravel/horizon was not opened. The queue worker lines shown are from laravel/framework, and no worker was sent a signal for this page.',
        '"Programming Rust" and "Design Patterns and Best Practices in Rust" are listed by section title from the vault notes; their text was not read.',
    ],
];
