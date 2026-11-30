<?php

return [
    'slug' => 'actors',
    'name' => 'Actors',
    'family' => 'concurrency',
    'lineage' => 'Concurrency pattern (actor model), not Gang of Four',
    'aka' => ['Owner task', 'Task and handle', 'Manager task'],
    'lede' => 'Give mutable state one owner, and send it messages.',
    'scope' => <<<'TXT'
This page covers the small form of the actor pattern on Tokio: one spawned task that owns the runner's state, a bounded `mpsc` mailbox in front of it, and a `oneshot` channel per job for the stop signal. It leaves out actor frameworks, supervision, and anything that crosses a process boundary. It assumes you have seen `async` and `.await`, and that you know what a queue worker does.
TXT,
    'scene' => <<<'TXT'
The runner lived inside an `Arc<Mutex<Runner>>`, and the thread that ran a job took the lock on its first line. The guard it got back stayed in scope until the closure ended, so the lock was held for as long as the job ran. `cancel_task` asked for the same lock. It waited there like a second car at a one-lane bridge, and when the job finished it crossed and set `is_running` to `false` on a task that was already done.
TXT,
    'body' => [
        <<<'TXT'
Sometimes a lock fixes every borrow error and still leaves nobody in charge. Anyone holding the `Arc` can change the state, and whoever holds the guard longest decides how long the rest wait. Thankfully, there's another arrangement: give the state to one task and have everyone else send it messages. Take a look at Example 1.
TXT,
        <<<'TXT'
A bounded mailbox makes you say what happens when it is full. Take a look at Example 2, which holds both answers.
TXT,
        <<<'TXT'
Example 3 is the test that cancels a job while it runs.
TXT,
        <<<'TXT'
A note on the name. Tokio's module documentation for `mpsc` (Example 5) doesn't describe an actor pattern, and the Tokio tutorial's page on channels builds this same arrangement and calls it a manager task. Alice Ryhl's "Actors with Tokio" uses the word, and gives the split this page follows: "the task and the handle." It is a concurrency pattern, not a Gang of Four one.
TXT,
        <<<'TXT'
The Laravel instinct is the queue worker, a long-running loop that takes the next job and runs it (Example 4). The script draws one line between the two. In its comparison a Laravel job payload is serialized onto a durable queue, and a message here is moved into a mailbox that lives in this process and nowhere else.
TXT,
        <<<'TXT'
You can also keep the lock. If you're unsure whether you need an owner task, I'd stay with `Arc<Mutex<T>>` for state that is touched briefly, and move to an owner when something has to stay responsive while work runs.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'Stop 5 of 7, Run and cancel · chapter 12 · pattern 10 of 12',
            'said' => <<<'TXT'
The stop's question is "What state is it in, and who can change it?" and actors take the second half. The script starts from a lock held for the whole job, so cancel waits until the job is over. It pairs the fix with the Laravel queue worker and job payload, builds an owner task behind a mailbox of 32, and shows a full mailbox refusing from one sender and waiting from another. By the script's own account the checks prove cancel is received while a job runs and overload has a stated rule, and do not prove that work survives a crash.
TXT,
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The owner\'s loop: one message at a time',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 12, frame 12.4 · rustcheck/actors/src/lib.rs L60–73 · cargo test on rustc 1.97.0 with tokio 1.54.1, 2026-11-29: 3 passed',
            'language' => 'rust',
            'code' => <<<'CODE'
            while let Some(msg) = rx.recv().await {
                match msg {
                    Message::Start(task) => {
                        let (stop, stopped) = oneshot::channel();
                        jobs.insert(task.id.clone(), (stop, tokio::spawn(run(task, stopped))));
                    }
                    Message::Cancel(id) => {
                        if let Some((stop, job)) = jobs.remove(&id) {
                            let _ = stop.send(());
                            stopping.push((id, job));
                        }
                    }
                }
            }

CODE,
            'walkthrough' => <<<'TXT'
This loop runs inside a task started with `tokio::spawn`, and that task owns `rx`, the `jobs` map and the `stopping` list; nothing outside can reach them. `rx` is the receiving end of `mpsc::channel::<Message>(capacity)`, and `RunnerHandle::spawn()` sets the capacity to 32. On `Start` the owner makes a `oneshot` pair, spawns the job as a task of its own, and keeps the sending half. On `Cancel` it removes the job, sends the stop signal, and keeps the join handle so shutdown can still wait for it. The owner never awaits a job inside the loop, so it is free to hear the next message.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'A full mailbox: refuse now, or wait for room',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 12, frame 12.6 · rustcheck/actors/src/lib.rs L91–100',
            'language' => 'rust',
            'code' => <<<'CODE'
    pub fn try_submit(&self, msg: Message) -> Result<(), SubmitError> {
        self.tx.try_send(msg).map_err(|error| match error {
            mpsc::error::TrySendError::Full(_) => SubmitError::Full,
            mpsc::error::TrySendError::Closed(_) => SubmitError::Closed,
        })
    }

    pub async fn submit(&self, msg: Message) -> Result<(), SubmitError> {
        self.tx.send(msg).await.map_err(|_| SubmitError::Closed)
    }

CODE,
            'walkthrough' => <<<'TXT'
`try_submit` calls `try_send`, which returns at once. A full mailbox comes back as `SubmitError::Full`, so a button can say busy. `submit` is `async` and awaits `send`, which waits until there is room; the only error left is `Closed`. You choose per sender.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'Cancel lands while the job runs',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 12, frame 12.5 · rustcheck/actors/src/lib.rs L116–126 · passed',
            'language' => 'rust',
            'code' => <<<'CODE'
    #[tokio::test]
    async fn cancel_lands_while_a_job_runs() {
        let runner = RunnerHandle::spawn();
        runner.submit(Message::Start(task("t-42"))).await.unwrap();
        runner.submit(Message::Cancel(TaskId("t-42".into()))).await.unwrap();

        let report = runner.shutdown().await.unwrap();

        assert_eq!(report.cancelled, vec![TaskId("t-42".into())]);
        assert!(report.completed.is_empty());
    }

CODE,
            'walkthrough' => <<<'TXT'
The helper `task()` gives the job a thirty-second timeout. The test submits `Start`, then `Cancel` for the same ID, then shuts down and reads the report. The ID is in `cancelled` and `completed` is empty, and the whole test run finished in under a second.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'Laravel\'s worker asks for the next job',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Queue/Worker.php L275–277',
            'language' => 'php',
            'code' => <<<'CODE'
            $job = $this->getNextJob(
                $this->manager->connection($connectionName), $queue
            );

CODE,
            'walkthrough' => <<<'TXT'
These lines sit inside `Worker::daemon()`, in the `while (true)` loop that opens at L254. When a job comes back, the loop calls `runJob()` at L289 and goes round again.
TXT,
            'source' => 'S2',
        ],
        [
            'caption' => 'What Tokio documents about the channel',
            'origin' => 'rust',
            'class' => 'documented',
            'locator' => 'tokio 1.54.1 · tokio::sync::mpsc module page and mpsc::Sender',
            'language' => 'rust',
            'code' => null,
            'walkthrough' => <<<'TXT'
The module page describes a multi-producer, single-consumer channel in bounded and unbounded forms, and says a full bounded channel makes `send` wait. The `Sender` page gives `try_send` two errors, `Full` and `Closed`. Neither page describes an actor.
TXT,
            'source' => 'S63',
        ],
    ],
    'turn' => <<<'TXT'
So cancel lands while the job runs, and a full mailbox has a rule. Ask where a message is while it waits. It is in memory, in this process, in a queue of at most 32. If the process dies the mailbox dies with it, and a channel supplies no persistence, no retry after a crash and no exactly-once execution. Which of your messages could you afford to lose? Which sender should wait for room, and which should be told no?
TXT,
    'testing' => <<<'TXT'
Three tests passed for this page on rustc 1.97.0 with tokio 1.54.1. `cancel_lands_while_a_job_runs` is Example 3. A copy of the crate in which the owner awaits each job inside its loop (and the timeout is cut to two seconds) was also run, and there the same test failed with an empty `cancelled` list. `a_full_mailbox_refuses_instead_of_waiting` builds a mailbox of one and gets `Err(SubmitError::Full)` from the second `try_submit`. What this proves is that cancel is received while a job runs and that overload has a stated rule. What it doesn't prove is that work survives a crash. The mailbox lives in memory.
TXT,
    'tldr' => <<<'TXT'
An actor here is one task that owns the state and reads messages from a bounded mailbox; everyone else holds a handle and asks. Because the owner never waits on a job, cancel is heard mid-run, and a full mailbox either refuses or makes the sender wait. None of it is durable.
TXT,
    'related' => ['raii', 'enums', 'producer-consumer', 'command', 'functional-core'],
    'bibliography' => [
        ['source' => 'S63', 'locator' => 'module page; Sender::send and Sender::try_send'],
        ['source' => 'S64', 'locator' => 'module page'],
        ['source' => 'S65', 'locator' => 'whole page; section "Backpressure and bounded channels"'],
        ['source' => 'S69', 'locator' => 'whole post'],
        ['source' => 'S77', 'locator' => 'ch. 10, "Concurrency (and Parallelism)": section "Actors" (title only)'],
        ['source' => 'S76', 'locator' => 'ch. 19, "Threads": sections "Channels" and "Shared Mutable State" (titles only)'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Queue/Worker.php L240–312'],
        ['source' => 'S20', 'locator' => 'ch 12, frames 12.1–12.10'],
        ['source' => 'S75', 'locator' => 'rustcheck/actors/src/lib.rs'],
    ],
    'unverified' => [
        'The script badges its excerpts as verified on rustc 1.97.0, but its code files were not available. The Rust here is a reconstruction from the script\'s frame descriptions, compiled and run for this page. Its jobs sleep; they do not run a process.',
        'The scene retells the script\'s account of its generated starting code. The lock held across the job was not reproduced.',
        'The full-mailbox test relies on Tokio\'s single-threaded test runtime, where the owner task does not run between the two `try_submit` calls. It was not run on a multi-threaded runtime.',
        'That a Laravel job payload is serialized onto a durable queue is the script\'s comparison. No queue driver was opened for this page, and durability depends on the driver.',
        'Nothing about crashes was tested. That a channel gives no persistence, retry or exactly-once execution is the script\'s statement; it is consistent with the fetched Tokio pages, which promise none of those.',
        '"Rust for Rustaceans" and "Programming Rust" are listed by section title from the vault notes; their text was not read.',
    ],
];
