<?php

return [
    'slug' => 'command',
    'name' => 'Command',
    'family' => 'behavioral',
    'lineage' => 'Gang of Four, behavioral',
    'aka' => ['Action'],
    'lede' => 'A request becomes an object, so it can be handed around, run now, or run later by something else.',
    'scope' => <<<'TXT'
This page covers the pattern in four settings: Laravel's bus `Dispatcher`, the callback IDs on the NativePHP talk page, the `RunnerCommand` enum in chapter 04 of the Rust script, and the "Actions" line on the Cleverness Is a Loan pricing sheet. It leaves out undo, command history, queue internals and Artisan console commands, which share the word and are a different thing. It assumes you have dispatched a job.
TXT,
    'scene' => <<<'TXT'
`Dispatcher::dispatchNow()` accepted its command as `mixed`. It did not ask what the command was for, any more than a mail slot asks about a letter. It looked in `$this->handlers` for a class registered against the command's class, and finding none, asked the command whether it had a `handle` method, settled for `__invoke` if it did not, and made the call through the container. Thirty lines up, `dispatch()` put one question to the same object first: was it an instance of `ShouldQueue`? It was. The object went to `dispatchToQueue()`, and the request finished without it.
TXT,
    'body' => [
        <<<'TXT'
A method call happens where you write it, when you write it. That is fine until the same operation has to start from a controller, a console command and a scheduled task, or has to happen after the response is sent. Copying the call to each place copies its rules too, and copies drift. Thankfully, you can turn the call into a thing: an object that carries what was asked for, and one place that knows how to run it. Take a look at Example 1.
TXT,
        <<<'TXT'
The book's Command encapsulates a request as an object, so that whatever issues requests can treat them all the same way. The 2025 talk called it the action pattern and showed a controller's `destroy` method receiving an action object and calling its `handle`. That slide's action deleted a model, so the example here is the bus, which the series note proposes for having an invoker, a command object and a handler in one file. Example 2 is the part that runs the command.
TXT,
        <<<'TXT'
You can also see the object shrink to almost nothing. On the NativePHP talk page (Example 3) the command is an ID. In the Rust script (Example 4) it is an enum variant that owns its payload.
TXT,
        <<<'TXT'
If an operation has one caller and runs inline, I'd leave it a method. I'd make it a command when a second entry point appears or when it has to leave the request.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 8 of 9, slides 104–122',
            'said' => 'Presents it as the action pattern: a behavior that could have been a method is stored, with everything needed to run it, in an object. Walks a controller whose `destroy` method receives a delete action and calls `handle`, with the container as the client. The summary slide lists parameterizing clients with requests, undoable operations and logging.',
            'basis' => 'read',
        ],
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 04 of 9, render phase',
            'said' => 'Reads the press handler as a Command whose invoker holds an ID and not a reference: `@press="refresh"` is registered and replaced with a stable callback ID, the native event carries the ID back, and PHP resolves it to the method. The page tags the claim as documented.',
            'basis' => 'read',
        ],
        [
            'talk' => 'rust-twelve',
            'where' => 'chapter 04, Commands (pattern 02, stop 2, Submit)',
            'said' => 'Replaces a `cancel_task` function with two direct callers by a `RunnerCommand` enum (`Start` and `Cancel`) and one `Runner::handle()`. A test submits `RunnerCommand::Cancel` with no UI. Its lede: "Represent what was requested as data, then handle it in one place." It separates the pattern from Artisan commands by name.',
            'basis' => 'read',
        ],
        [
            'talk' => 'laracon-us-26',
            'where' => 'pricing sheet, entry "Actions"',
            'said' => 'Prices the Laravel form. The seam is one invokable class per business verb, resolved from the container. It pays when the same verb runs from controllers, commands and jobs and a test fakes one class. It charges when every noun grows a handful of thin verb classes.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'One object, two fates',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Bus/Dispatcher.php L84–89 (commandShouldBeQueued() L247–250)',
            'language' => 'php',
            'code' => <<<'CODE'
    public function dispatch($command)
    {
        return $this->queueResolver && $this->commandShouldBeQueued($command)
            ? $this->dispatchToQueue($command)
            : $this->dispatchNow($command);
    }
CODE,
            'walkthrough' => 'The dispatcher is the invoker. Given a queue resolver and a command that implements `ShouldQueue`, it sends the object to a queue; otherwise it runs the object in this process. The caller wrote the same `dispatch($command)` either way. Only an object can be treated like this, because a method call cannot be handed to something else to make later.',
            'source' => 'S2',
        ],
        [
            'caption' => 'Finding something with a handle method',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Bus/Dispatcher.php L126–138 (dispatchNow() L118–141; getCommandHandler() L232–239)',
            'language' => 'php',
            'code' => <<<'CODE'
        if ($handler || $handler = $this->getCommandHandler($command)) {
            $callback = function ($command) use ($handler) {
                $method = method_exists($handler, 'handle') ? 'handle' : '__invoke';

                return $handler->{$method}($command);
            };
        } else {
            $callback = function ($command) {
                $method = method_exists($command, 'handle') ? 'handle' : '__invoke';

                return $this->container->call([$command, $method]);
            };
        }
CODE,
            'walkthrough' => 'There are two branches. If a handler was passed in or one is mapped to the command\'s class, the callback calls `handle` (or `__invoke`) on the handler and passes the command as data. If not, the command is its own handler, and the container calls its `handle` method so that the method\'s parameters are injected. The line after this excerpt sends the command through a pipeline and then into the callback.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A command reduced to an ID',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'Design Patterns in NativePHP (talk page on this site) · pattern 04, Command; claims table, row "@press"',
            'language' => null,
            'code' => null,
            'walkthrough' => 'The talk page quotes the NativePHP v4 docs for this: handlers are registered and replaced with stable callback IDs, and the native event carries the ID back for PHP to resolve. The page\'s figure caption draws the consequence, which is that the invoker can sit across a process boundary because a token is all it has to send. Calling this Command is the talk\'s reading of the docs, not a name the docs use.',
            'source' => 'S24',
        ],
        [
            'caption' => 'Intent as an enum',
            'origin' => 'rust',
            'class' => 'documented',
            'locator' => '12 Rust Patterns, One Task (script, DRAFT-C) · chapter 04, frames 04.4 and 04.5',
            'language' => null,
            'code' => null,
            'walkthrough' => 'The script describes the code and shows no file, so there is no excerpt. `RunnerCommand` has two variants: `Start` carries a project ID, a command and a path, and `Cancel` carries a task ID. `Runner::handle()` takes a `RunnerCommand`, and both the button and the CLI build one and call it. The test `a_test_submits_intent_directly` hands `handle()` a `Cancel` and asserts what was recorded.',
            'source' => 'S20',
        ],
        [
            'caption' => 'The remote control',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Head First Design Patterns, Chapter 6, The Command Pattern: "Implementing the Remote Control" to "More uses of the Command Pattern: queuing requests"',
            'language' => null,
            'code' => null,
            'walkthrough' => 'A remote with slots holds command objects and calls them when a button is pressed, knowing nothing about lights or fans. The chapter ends on queuing requests, which is the use Example 1 puts first.',
            'source' => 'S25',
        ],
    ],
    'turn' => <<<'TXT'
Once a request is an object, it outlives the moment it was made, and that is both the feature and the open question. A command that goes to a queue is serialized with whatever it held at dispatch and runs against whatever is true when a worker picks it up, which may be seconds later or, after a retry, a second time. The Rust script says as much about its own enum: the check proves every entry point reaches one handler, and it does not prove a recorded command is safe to replay. What happens in your app when the same command arrives twice? Does the command carry enough to tell?
TXT,
    'testing' => <<<'TXT'
Give a plain class a `handle()` method that records a value, pass an instance to `dispatchNow()`, and assert the value was recorded: the request ran with no controller and no route. Then make the class implement `ShouldQueue`, call `Bus::fake()`, dispatch it, and assert it was dispatched and `handle()` did not run. If the request were a method call and not an object, there would be nothing for the second test to capture.
TXT,
    'tldr' => 'A command is a request held as a value. Laravel\'s bus runs that value now or queues it; the NativePHP page shrinks it to a callback ID; the Rust script makes it an enum variant with one `handle()`. All four depend on the request being something you can pass along.',
    'related' => ['observer', 'strategy', 'enums', 'actors', 'producer-consumer'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Command, Intent'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Bus/Dispatcher.php L84–89, L118–141, L221–224, L232–239, L247–250, L260'],
        ['source' => 'S17', 'locator' => 'talk-08-.txt, slides 104–122; patterns.json episode 8'],
        ['source' => 'S20', 'locator' => 'chapter 04, Commands, frames 04.1–04.9'],
        ['source' => 'S22', 'locator' => 'PricingSheetContent.php L26–32, entry "Actions"'],
        ['source' => 'S24', 'locator' => 'pattern 04, Command: claim, figure caption, claims-table row'],
        ['source' => 'S25', 'locator' => 'Chapter 6: "The Command Pattern defined", "Implementing the Remote Control", "More uses of the Command Pattern: queuing requests"'],
    ],
    'unverified' => [
        'The Rust code for chapter 04 was not opened; only the script\'s description of it was read. The script records that its excerpts compiled on rustc 1.97.0 and that the test named above passed.',
        'The NativePHP documentation was not opened in this session. What the docs say is taken from the quotations on the talk page.',
        'The book\'s Intent was read as the vault\'s term note, which paraphrases it. Action as another name is taken from the 2025 talk\'s slides; the book\'s Also Known As section was not opened.',
        'Neither test under Testing was written or run.',
        'That a queued command is serialized and may run more than once is stated from general knowledge of Laravel queues; `dispatchToQueue()` (L260) was located, and its path was not traced or run here.',
        'The Head First example was read as vault notes on the book.',
    ],
];
