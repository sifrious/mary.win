<?php

return [
    'slug' => 'cqrs',
    'name' => 'CQRS',
    'family' => 'architectural',
    'lineage' => 'Not in the Gang of Four book or PoEAA. Martin Fowler (2011) credits Greg Young with describing it',
    'aka' => ['Command Query Responsibility Segregation'],
    'lede' => 'Use one model to change the data and a different model to read it.',
    'scope' => 'This page covers the split itself, what Laravel ships that resembles it without being it, and the price *Cleverness Is a Loan* puts on it. It leaves out event sourcing, message buses between services and eventual-consistency strategies. Neither book on this site\'s shelf catalogues the pattern; the source here is Martin Fowler\'s 2011 article. It assumes you have built one screen that reads slowly from a model you also write to.',
    'scene' => 'The model `Order` kept one shape for everyone. Checkout wrote to it through eleven validated columns. The sales dashboard read from it through the same class, with five relations eager-loaded and a sum over line items, and took 2.3 seconds. An index was added for the dashboard, and inserts at checkout slowed, like a kitchen drawer that holds both the knives and the mail. Then a column was denormalized for the dashboard. Checkout\'s validation now had a twelfth column to keep correct, and nothing at checkout ever read it.',
    'body' => [
        'Sometimes the screen that reads your data wants a shape that has little to do with the shape you validate on the way in, and one model serving both gets bent in each direction. There\'s a pattern for splitting them. Before the pattern, take a look at Example 1, which is something Laravel ships that looks like the split and isn\'t.',
        'Fowler\'s article states the idea as using a different model to update information than the model you use to read it. Two models, then, where Example 1 has two connections under one. In a Laravel application the write model is usually what you already have: validated commands or actions that change Eloquent models. The read model is the new part, such as a query class, a database view or a table shaped for one screen.',
        'The framework gives the write half somewhere to live. Example 2 is `Illuminate\\Bus\\Dispatcher`, which takes a command object and finds its handler. Nothing in `Illuminate` at the pinned tag matches a search for a query bus or for the letters CQRS, so the read half is yours to build.',
        'The talk\'s entry reads as follows. SEAM: Reads and writes split into separate paths — two representations of the same domain, each independently optimized. PAYS WHEN: the system is genuinely read-heavy and the read shape diverges hard from the write shape. CHARGES WHEN: every feature touches two paths, and consistency between them becomes your problem to service. Fowler\'s article carries a warning of its own, that "for most systems CQRS adds risky complexity."',
        'If one slow dashboard is the whole problem, I\'d write one query class or one database view for it and keep a single model everywhere else.',
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-26',
            'where' => 'pricing sheet entry 8 of 14',
            'said' => 'Read from the talk\'s pricing sheet and research notes, not from a recording. The talk prices CQRS as two representations of one domain. It pays when the system is read-heavy and the read shape has pulled away from the write shape. It charges every feature for two paths and leaves consistency between them with you.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'Two connections under one model is not two models',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Database/Connection.php L547–550',
            'language' => 'php',
            'code' => <<<'CODE'
    protected function getPdoForSelect($useReadPdo = true)
    {
        return $useReadPdo ? $this->getReadPdo() : $this->getPdo();
    }
CODE,
            'walkthrough' => '`Connection::select()` (L431) takes a `$useReadPdo` flag that defaults to true, and this method picks the read PDO or the write PDO from it. The Eloquent class, the columns and the query builder are the same on both. This moves read load to a second connection. It does not give reads a shape of their own.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The write half has a home',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Bus/Dispatcher.php L118–130',
            'language' => 'php',
            'code' => <<<'CODE'
    public function dispatchNow($command, $handler = null)
    {
        $uses = class_uses_recursive($command);

        if (isset($uses[InteractsWithQueue::class], $uses[Queueable::class]) && ! $command->job) {
            $command->setJob(new SyncJob($this->container, json_encode([]), 'sync', 'sync'));
        }

        if ($handler || $handler = $this->getCommandHandler($command)) {
            $callback = function ($command) use ($handler) {
                $method = method_exists($handler, 'handle') ? 'handle' : '__invoke';

                return $handler->{$method}($command);
CODE,
            'walkthrough' => '`dispatchNow()` receives a command object. If a handler is passed in or can be found with `getCommandHandler()`, the closure built here calls `handle()` or `__invoke()` on it with the command. The listing stops mid-method at the 14-line limit. See the Command page for the rest.',
            'source' => 'S2',
        ],
    ],
    'turn' => 'So reads have their own path and their own shape. Ask when the read side finds out about a write. If both paths hit the same tables inside one transaction, you have two classes and one truth, and the cost is the second code path. If the read side is a separate table filled afterwards, there is a moment when a user saves a form, lands on a list, and doesn\'t see what they saved. How long is that moment in your system? Who decided it was acceptable, and is the number written down anywhere?',
    'testing' => 'Add a column to the read model only, a precomputed total for instance, and ship the query that uses it. The write path\'s tests should pass untouched, with no change to its validation or its model. Then rename a write-side column and count the read-side files you had to open. If either change crosses over, you have one model with two names.',
    'tldr' => 'CQRS splits the model that writes from the model that reads. Laravel ships a command bus and read/write connections, and neither is the pattern. The talk says the split pays for read-heavy systems whose read shape has diverged, and charges every feature twice otherwise.',
    'related' => ['command', 'service-layer', 'repository', 'observer'],
    'bibliography' => [
        [
            'source' => 'S55',
            'locator' => 'Whole entry (definition; attribution; the warning on complexity)',
        ],
        [
            'source' => 'S22',
            'locator' => 'entries(): key cqrs',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/Database/Connection.php L431, L547–550, L1387, L1413; src/Illuminate/Bus/Dispatcher.php L118–130',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not written or run.',
        'The SEAM, PAYS WHEN and CHARGES WHEN lines are copied from the talk\'s pricing sheet file (sifrious/clever @b5939c3, read on Mary\'s machine). No recording or slide deck of the talk was read.',
        'The search of `Illuminate` at v13.44.1 for a query bus was a text search for QueryBus and CQRS in any case. It found nothing; that is not proof the idea appears nowhere under another name.',
        'Greg Young\'s own CQRS document is recorded name-only in the talk\'s research ledger and was not opened. The attribution here is Fowler\'s, from his page.',
        'The expansion of the acronym is given from general knowledge of the term; the fetched summary of Fowler\'s page did not spell it out.',
        'How the read PDO is configured, and that it normally points at a replica, was not read from the framework\'s configuration code.',
    ],
];
