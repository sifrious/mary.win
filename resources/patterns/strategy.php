<?php

return [
    'slug' => 'strategy',
    'name' => 'Strategy',
    'family' => 'behavioral',
    'lineage' => 'Gang of Four, behavioral',
    'aka' => [],
    'lede' => 'One object holds another that does the varying part of the work, and calls it without asking which one it got.',
    'scope' => <<<'TXT'
This page covers three cases: the session `Store` and its `SessionHandlerInterface` in laravel/framework v13.44.1, the `CodeAnalyzer` contract on this site, and the narrowed `Executor` trait in chapter 09 of the Rust script. It leaves out the database session handler, by the series rule, and the choice between generics and `dyn` in Rust beyond one sentence. It assumes you have changed `SESSION_DRIVER` and watched nothing else change. The factory page covers how the handler gets chosen.
TXT,
    'scene' => <<<'TXT'
`Illuminate\Session\Store` took a `SessionHandlerInterface` as its second constructor argument and kept it in `$this->handler`. It called `read()` on that property on L128 and `write()` on L187. Its `use` block, sixteen lines long, imported no handler class. The store understood a session to be a string that came from somewhere and went back there. With the driver set to `array`, `createArrayDriver()` handed it an `ArraySessionHandler`, and `save()` wrote the session, by the same call on L187, into a PHP array that ended with the process.
TXT,
    'body' => [
        <<<'TXT'
A class that saves sessions to files works until you want cookies, and then it grows an `if`. A third backend makes it a `match`, and now every method that touches storage has one. There's a simpler way. Name the two or three calls the class makes, put them in an interface, and hand the class an object that answers them. Take a look at Example 1.
TXT,
        <<<'TXT'
In the book's terms `Store` is the context, `SessionHandlerInterface` is the strategy, and `FileSessionHandler`, `CookieSessionHandler` and `ArraySessionHandler` are concrete strategies. The interface is PHP's own. The 2025 talk gave three contexts for the pattern at once (controllers returning views, middleware and their `handle` method, and service managers building sessions); the note proposing this example narrows it to the one where a context visibly holds a single interchangeable object.
TXT,
        <<<'TXT'
You can also write one in a few lines of your own. Example 3 is the smaller of two analyzers on this site, and Example 4 is the Rust version, where the interesting move is making the interface smaller.
TXT,
        <<<'TXT'
If there is one implementation and you cannot name the second, I'd call the class directly and skip the interface. The Rust chapter ends on the same condition: the interface is worth naming once somebody redirects the behavior behind it.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 7 of 9, slides 98–103',
            'said' => 'Describes a strategy as an interface used from some context it is decoupled from, and points at three places already shown in the talk: controller methods returning views, middleware sharing a `handle` function, and service managers building sessions. The summary: the context maintains a reference to a strategy object, and concrete strategies implement the interface.',
            'basis' => 'read',
        ],
        [
            'talk' => 'rust-twelve',
            'where' => 'chapter 09, Strategy (pattern 07, stop 4, Start)',
            'said' => 'Starts from a generated `Executor` trait with four methods and cuts it to one, `execute`, which borrows a `ReadyTask` and returns a `Result`. A `FakeExecutor` implements the same trait and starts no process. Its lede: "Define the narrow behavior the caller actually needs." The chapter carries a line from Cleverness Is a Loan about a named interface earning its place.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The context is handed its strategy',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Session/Store.php L85–91',
            'language' => 'php',
            'code' => <<<'CODE'
    public function __construct($name, SessionHandlerInterface $handler, $id = null, $serialization = 'php')
    {
        $this->setId($id);
        $this->name = $name;
        $this->handler = $handler;
        $this->serialization = $serialization;
    }
CODE,
            'walkthrough' => 'The second parameter is typed `SessionHandlerInterface`, so any object implementing it is accepted. The constructor stores it and does nothing else with it. `Store` never constructs a handler; `SessionManager::buildSession()` on L196 passes one in.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The one line that writes',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Session/Store.php L181–192 (read on L128)',
            'language' => 'php',
            'code' => <<<'CODE'
    public function save()
    {
        $this->ageFlashData();

        $this->prepareErrorBagForSerialization();

        $this->handler->write($this->getId(), $this->prepareForStorage(
            $this->serialization === 'json' ? json_encode($this->attributes, JSON_INVALID_UTF8_SUBSTITUTE) : serialize($this->attributes)
        ));

        $this->started = false;
    }
CODE,
            'walkthrough' => '`save()` does the store\'s own work first: it ages flash data and prepares the error bag. Then it serializes the attributes and calls `write()` on the handler with the session id. Where the bytes go is the handler\'s business. `FileSessionHandler::write()` is on L108 of its file and `ArraySessionHandler::write()` on L104 of its own; both have the signature `write($sessionId, $data): bool`.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A strategy that declines to do the work',
            'origin' => 'own',
            'class' => 'executed',
            'locator' => 'mary.win prod @893869c · app/Analysis/NullCodeAnalyzer.php L14–20 (contract: app/Contracts/CodeAnalyzer.php; other implementation: app/Analysis/HttpCodeAnalyzer.php L16–49)',
            'language' => 'php',
            'code' => <<<'CODE'
final class NullCodeAnalyzer implements CodeAnalyzer
{
    public function analyze(array $repositoryData): AnalysisResult
    {
        return AnalysisResult::unavailable();
    }
}
CODE,
            'walkthrough' => 'The contract has one method, `analyze(array $repositoryData): AnalysisResult`. This implementation returns `AnalysisResult::unavailable()` and touches no network. `HttpCodeAnalyzer` implements the same method with an HTTP call. `RepositoryController` holds a `CodeAnalyzer` and cannot tell which it has. Executed here: `AnalyzerBindingTest.php` passed, 3 of 3, in a clone of prod.',
            'source' => 'S23',
        ],
        [
            'caption' => 'One capability, two implementations',
            'origin' => 'rust',
            'class' => 'documented',
            'locator' => '12 Rust Patterns, One Task (script, DRAFT-C) · chapter 09, frames 09.2, 09.4 and 09.5',
            'language' => null,
            'code' => null,
            'walkthrough' => 'The script describes the code and shows no file, so there is no excerpt. The generated trait had `execute`, `log`, `notify` and `save_record`, and a fake had to stub all four. The narrowed trait keeps `execute`; logging and saving move to the code around it. `Runner` is generic over `E: Executor`, so the implementation is picked at compile time, and the script names `dyn Executor` as the form for a choice made at run time.',
            'source' => 'S20',
        ],
        [
            'caption' => 'Ducks that fly differently',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Head First Design Patterns, Chapter 1, Intro to Design Patterns: "Designing the Duck Behaviors" to "Setting behavior dynamically"',
            'language' => null,
            'code' => null,
            'walkthrough' => 'The SimUDuck example moves flying and quacking out of the duck class into behavior objects the duck holds, and then swaps one while the program runs. It is the same move as Example 1 with a setter in place of a constructor argument.',
            'source' => 'S25',
        ],
    ],
    'turn' => <<<'TXT'
The store calls `write()` and the handler writes, and from inside `Store` the three handlers are the same. They are not the same from anywhere else: one persists across requests on a disk, one rides along in the response and is bound by what a cookie can hold, one forgets everything when the process ends, and the interface, being a list of method signatures, has no place to say so. What does your context assume about its strategy that the interface does not state? Would the code holding a `CodeAnalyzer` behave correctly if every call came back unavailable, forever?
TXT,
    'testing' => <<<'TXT'
Build a `Store` with an `ArraySessionHandler`, `put()` a value and `save()`. Build a second `Store` with the same handler and session id, `start()` it, and assert the value is there. If `Store` wrote anywhere except through its handler, the second store would come up empty. The Rust script's check is the same idea: `the_fake_sees_the_task_and_runs_no_process` starts a task against the fake and asserts the fake saw one.
TXT,
    'tldr' => '`Store` holds a `SessionHandlerInterface` and calls `read()` and `write()` on it; file, cookie and array handlers are interchangeable behind that interface. The same shape is `CodeAnalyzer` on this site and the one-method `Executor` trait in the Rust script.',
    'related' => ['factory', 'inversion-of-control', 'adapter', 'composition-root', 'command'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Strategy, Intent; Participants'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Session/Store.php L5–22, L85–91, L128, L181–192; src/Illuminate/Session/SessionManager.php L40–45, L196–205; FileSessionHandler.php L11, L93, L108; CookieSessionHandler.php L11; ArraySessionHandler.php L9, L82, L104'],
        ['source' => 'S17', 'locator' => 'talk-07-.txt, slides 98–103; patterns.json episode 7'],
        ['source' => 'S20', 'locator' => 'chapter 09, Strategy, frames 09.1–09.9'],
        ['source' => 'S23', 'locator' => 'app/Contracts/CodeAnalyzer.php; app/Analysis/NullCodeAnalyzer.php L14–20; app/Analysis/HttpCodeAnalyzer.php L16–49'],
        ['source' => 'S25', 'locator' => 'Chapter 1: "Designing the Duck Behaviors", "Setting behavior dynamically"'],
    ],
    'unverified' => [
        'The Rust code for chapter 09 was not opened; only the script\'s description of it was read. The script records that its excerpts compiled on rustc 1.97.0 and that the test named above passed.',
        'The book\'s Intent and participant names were read as the vault\'s term notes; the book text was not opened in this session.',
        'The `Store` test under Testing was not written or run.',
        'The turn\'s descriptions of the three handlers (disk, cookie, in-memory) come from their class names and `write()` bodies at the pinned tag; cookie size limits were not looked up.',
        'The line the Rust chapter attributes to Cleverness Is a Loan was read in the script only, not in the Cleverness material.',
        'The Head First example was read as vault notes on the book.',
    ],
];
