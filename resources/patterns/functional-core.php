<?php

return [
    'slug' => 'functional-core',
    'name' => 'Functional Core',
    'family' => 'architectural',
    'lineage' => 'Architectural pattern, not Gang of Four',
    'aka' => ['Functional core, imperative shell', 'Effect shell'],
    'lede' => 'Separate the decision from the effects.',
    'scope' => <<<'TXT'
This page covers one cut: lifting a rule out of the code that performs its effects, so the rule is a function from facts to a value. It shows the cut in a Rust runner and in this site's word game. It leaves out effect systems, monads and anything else from functional programming at large, and it leaves out how the shell serializes access, which the actors page takes up. It assumes you have written a unit test.
TXT,
    'scene' => <<<'TXT'
The agent's `start_task` did six jobs between its first line and its last. It read the config, built an executor, took a lock, ran a process, wrote a log line and saved a record. One of its lines held the rule for whether a task may start at all, and that line sat after the lock and before the process, like a fuse wired in behind the oven. The function saw no difficulty in the arrangement. A test that wanted to ask the rule one question found it had to start a real process to hear the answer.
TXT,
    'body' => [
        <<<'TXT'
Sometimes the only way to test a rule is to run everything around it. The rule is two lines; the test needs a config file, a lock and a child process. Thankfully, the rule can be lifted out as a function that takes facts and returns a value. Take a look at Example 1.
TXT,
        <<<'TXT'
Example 2 is its test, and the test builds its facts by hand.
TXT,
        <<<'TXT'
This site has the same shape in PHP. Example 3 is `Rules::submit()` from the four-letter-words package, whose docblock calls it "Pure — same inputs, same result; no time, no randomness, no I/O." Example 4 is the Livewire component around it, and its three steps are the shell's whole job: parse the input, call the core, act on what came back.
TXT,
        <<<'TXT'
The name functional core, imperative shell is the title of a 2012 Destroy All Software screencast. Its catalog page describes a functional core wrapped by a shell that handles stdin, stdout, the database and the network. This is an architectural pattern, not a Gang of Four one. The script pairs it with a move Laravel developers know, from a fat controller to an action class a test can reach.
TXT,
        <<<'TXT'
If you're unsure where to cut, I'd pull out the smallest function that returns its decision as a value, and leave every effect where it was.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'rust-twelve',
            'where' => 'Stop 3 of 7, Validate and decide · chapter 08 · pattern 6 of 12',
            'said' => <<<'TXT'
The stop's question is "Is it allowed to start, and who decides?" The script starts from one function doing six jobs with the start rule buried between a lock and a process, pairs the fix with the fat controller and the action class, and extracts `decide()`. Its check is a test of `Busy` with no I/O. By the script's own account that proves the start rule gives the same answer for the same facts, and does not prove the real start is race-free.
TXT,
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'decide(): facts in, a decision out',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 08, frame 08.4 · rustcheck/functional-core/src/lib.rs L32–39 · cargo test on rustc 1.97.0, 2026-11-29: 3 passed',
            'language' => 'rust',
            'code' => <<<'CODE'
pub fn decide(state: &RunnerState, command: &RunnerCommand) -> Result<Decision, Rejection> {
    match command {
        RunnerCommand::Start(_) if state.is_full() => Err(Rejection::Busy),
        RunnerCommand::Start(_) => Ok(Decision::StartNow),
        RunnerCommand::Cancel(id) if state.running.contains(id) => Ok(Decision::CancelRunning),
        RunnerCommand::Cancel(_) => Err(Rejection::UnknownTask),
    }
}

CODE,
            'walkthrough' => <<<'TXT'
`decide` borrows two things: a `RunnerState` (which tasks are running, and the capacity) and a `RunnerCommand`. It returns `Result<Decision, Rejection>`. A `Start` against a full runner is `Err(Rejection::Busy)`; a `Start` with room is `Ok(Decision::StartNow)`; the two `Cancel` arms work the same way. The function reads no clock, opens no file and starts no process. It returns a value that says what to do, and something else does it.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'Busy, tested with hand-built facts',
            'origin' => 'rust',
            'class' => 'executed',
            'locator' => 'Reconstruction of twelve-patterns script ch 08, frame 08.5 · rustcheck/functional-core/src/lib.rs L49–54 · cargo test on rustc 1.97.0, 2026-11-29: passed',
            'language' => 'rust',
            'code' => <<<'CODE'
    #[test]
    fn start_is_busy_when_the_slot_is_taken() {
        let state = RunnerState { running: vec![id("t-1")], capacity: 1 };

        assert_eq!(decide(&state, &RunnerCommand::Start(id("t-2"))), Err(Rejection::Busy));
    }

CODE,
            'walkthrough' => <<<'TXT'
The test writes a `RunnerState` literal with one running task and a capacity of one, asks about a `Start`, and expects `Busy`. No process ran and nothing touched the disk.
TXT,
            'source' => 'S75',
        ],
        [
            'caption' => 'The word game\'s one decision',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · packages/four-letter-words/src/Core/Rules.php L16–28',
            'language' => 'php',
            'code' => <<<'CODE'
    public function submit(Chain $chain, Word $candidate, Dictionary $dictionary): MoveResult
    {
        // R4: a word that isn't real ends the run — first move or not.
        if (! $dictionary->contains($candidate)) {
            return MoveResult::lost(LossReason::NotAWord, $chain);
        }

        $current = $chain->currentWord();

        // R2: the first word may be any real word — there is nothing to change from yet.
        if ($current === null) {
            return MoveResult::accepted($chain->play($candidate));
        }

CODE,
            'walkthrough' => <<<'TXT'
`submit()` takes the run so far, the candidate word and the dictionary, and returns a `MoveResult`. Every branch returns a value built from its arguments. The method goes on to L42 with two more rules of the same form.
TXT,
            'source' => 'S23',
        ],
        [
            'caption' => 'The shell: call the core, then act',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · app/Livewire/Games/FourLetterWords.php L44–55',
            'language' => 'php',
            'code' => <<<'CODE'
        $result = (new Rules)->submit(
            Chain::fromWords(...array_map(Word::of(...), $this->played)),
            $candidate,
            WordList::dictionary(),
        );

        // (b) dispatch the core's decision — no game logic here.
        if ($result->accepted) {
            $this->played[] = $candidate->value;

            return ['ok' => true, 'streak' => $result->streak()];
        }

CODE,
            'walkthrough' => <<<'TXT'
The component gathers the facts (the words played so far, the candidate, the dictionary) and calls `Rules::submit()`. Then it reads `$result->accepted` and performs the effect: it appends to `$this->played`, which is the component's state. The comment in the middle is the code's own.
TXT,
            'source' => 'S23',
        ],
    ],
    'turn' => <<<'TXT'
So the rule is tested one case at a time with no I/O. Ask what `decide` was told. It was told the facts as of one instant. The crate behind Example 1 has a second test in which two callers ask about the same empty runner, and `decide` answers `StartNow` to both, and it is right both times. Which of them gets the slot? `decide` can't say, because claiming a slot is an effect. Does your shell hold `&mut self` from the decision through the claim? Does one task own the state? Or is there a gap between the two?
TXT,
    'testing' => <<<'TXT'
`start_is_busy_when_the_slot_is_taken` in Example 2 fails if the guard on the first arm of `decide` is removed. Three tests passed for this page on rustc 1.97.0, and none of them started a process. What that proves is that the start rule gives the same answer for the same facts. What it doesn't prove is that the real start is race-free; tests of `decide()` alone can't show that. The script names the test that would: start two tasks at once against one slot and expect one `Busy`. That integration test was not written for this page. The PHP core is tested the same way: in `packages/four-letter-words/tests/RulesTest.php`, the helper `flwSubmit()` at L20–23 calls `Rules::submit()` with a hand-built `Chain` and dictionary.
TXT,
    'tldr' => <<<'TXT'
A functional core is the rule written as a function from facts to a decision, with the effects left in a shell that gathers, decides and applies. The rule can then be tested without I/O. Whether the decision is still true when the effect runs is the shell's problem, and it needs its own test.
TXT,
    'related' => ['typed-results', 'actors', 'command', 'service-layer'],
    'bibliography' => [
        ['source' => 'S68', 'locator' => 'catalog page for the screencast (description only)'],
        ['source' => 'S20', 'locator' => 'ch 08, frames 08.1–08.9'],
        ['source' => 'S75', 'locator' => 'rustcheck/functional-core/src/lib.rs'],
        ['source' => 'S23', 'locator' => 'packages/four-letter-words/src/Core/Rules.php L7–42; app/Livewire/Games/FourLetterWords.php L38–62; packages/four-letter-words/tests/RulesTest.php L20–23'],
        ['source' => 'S80', 'locator' => 'Part I, "Functional Basics", section "Immutability"; Part IV, "Functional Pragmatics" (titles only)'],
        ['source' => 'S81', 'locator' => 'ch. 23, "Presenters and Humble Objects" (chapter title only)'],
    ],
    'unverified' => [
        'The script badges its excerpts as verified on rustc 1.97.0, but its code files were not available. The Rust here is a reconstruction from the script\'s frame descriptions, compiled and run for this page.',
        'The integration test the script asks for (two starts against one slot) does not exist in the check crate.',
        'The Destroy All Software screencast was not watched; only its catalog description was read.',
        '"Functional Design" and "Clean Architecture" are listed by part and chapter title from the vault notes; their text was not read, so this page makes no claim about what they say.',
        '`RulesTest.php` was read, not run, for this page. That `Rules::submit()` does no I/O rests on its docblock and on reading L16–42, not on a tool.',
    ],
];
