<?php

return [
    'slug' => 'repository',
    'name' => 'Repository',
    'family' => 'enterprise',
    'lineage' => 'Patterns of Enterprise Application Architecture, object-relational metadata mapping — the catalog page credits Edward Hieatt and Rob Mee',
    'aka' => [],
    'lede' => 'An object that looks like an in-memory collection of domain objects and hides where they are kept.',
    'scope' => 'This page covers the repository as Laravel applications usually meet it, an interface wrapped around Eloquent, and the price *Cleverness Is a Loan* puts on that. It shows why Eloquent leaves no gap for the pattern to sit in, and one place in the framework where a real substitution exists. It leaves out Unit of Work, Query Object and specification objects. For the alternative that changes the model itself, see the Data Mapper page.',
    'scene' => 'The interface `UserRepository` held that nobody past it knew about the database. It declared four methods, and the first, `find(int $id)`, returned `App\\Models\\User`. A controller received that `User` through the interface and, three lines later, called `->orders()->where(\'paid\', false)->get()` on it. The interface stood in the hallway like a screen door with the screen out. The query ran. It did not pass through any of the four methods.',
    'body' => [
        'Sometimes the code that decides things shouldn\'t care where records are stored. With Eloquent it can always find out, because the record is the model and the model can query. Take a look at Example 1 to see how close together those two things sit.',
        'Fowler\'s catalog puts Repository on the far side of a gap that Eloquent doesn\'t have. Its one-line definition starts "Mediates between the domain and data mapping layers" and goes on to an interface that behaves like a collection. Notice what that assumes: a data mapping layer already sits underneath. Over Eloquent there is none, so a repository interface there is doing a different job.',
        'The talk says which job. Its entry reads as follows. SEAM: An interface wraps Eloquent behind constructor injection — an authored seam you service, bought to stand in for the missing seam Active Record leaves between business rules and the database. PAYS WHEN: the substitution is real — a second persistence system exists, or a migration away from Eloquent is genuinely underway. CHARGES WHEN: the full system never materializes — the interface tax falls due on every query while Eloquent\'s borrowed behavior leaks through the authored seam anyway.',
        'Thankfully, the framework holds a case where the substitution is real, and it works as a standard to measure your own against. Examples 2 and 3 are one method on two classes that both implement `Illuminate\\Contracts\\Auth\\UserProvider`. One reads users through an Eloquent model. The other reads them through the query builder and never touches a model. `CreatesUserProviders::createUserProvider()` picks between them from the `driver` key in config (L36–42). The framework doesn\'t call this a repository; that is this page\'s reading. What it shows is two persistence strategies that both ship.',
        'If Eloquent is the only persistence you have and no migration is scheduled, I\'d query the model directly and keep the queries worth reusing in scopes.',
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-26',
            'where' => 'pricing sheet entry 5 of 14',
            'said' => 'Read from the talk\'s pricing sheet and research notes, not from a recording. The talk calls a repository over Eloquent an authored seam standing in for the one Active Record leaves out. It pays when a second persistence system is real. Its aside: defensible as a transition, expensive as a permanent costume.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'An Eloquent model saves itself',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Database/Eloquent/Model.php L1446–1455',
            'language' => 'php',
            'code' => <<<'CODE'
        if ($this->exists) {
            $saved = $this->isDirty() ?
                $this->performUpdate($query) : true;
        }

        // If the model is brand new, we'll insert it into our database and set the
        // ID attribute on the model to the value of the newly inserted row's ID
        // which is typically an auto-increment value managed by the database.
        else {
            $saved = $this->performInsert($query);
CODE,
            'walkthrough' => 'This is the middle of `Model::save()` (L1430–1471). The model checks its own `$exists` flag and runs its own update or insert, through a query it built for itself at L1434. Fowler\'s catalog names this shape Active Record: an object that wraps a row and carries the database access along with it. No second object stands between the business rule and the table.',
            'source' => 'S2',
        ],
        [
            'caption' => 'One contract, read through Eloquent',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Auth/EloquentUserProvider.php L52–59',
            'language' => 'php',
            'code' => <<<'CODE'
    public function retrieveById($identifier)
    {
        $model = $this->createModel();

        return $this->newModelQuery($model)
            ->where($model->getAuthIdentifierName(), $identifier)
            ->first();
    }
CODE,
            'walkthrough' => '`retrieveById()` creates the configured model, builds a model query, and returns the first match.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The same contract, read without a model',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Auth/DatabaseUserProvider.php L55–60',
            'language' => 'php',
            'code' => <<<'CODE'
    public function retrieveById($identifier)
    {
        $user = $this->connection->table($this->table)->find($identifier);

        return $this->getGenericUser($user);
    }
CODE,
            'walkthrough' => 'The same method name on a different class. It asks the connection for a table row and wraps the row with `getGenericUser()`. No Eloquent model is involved, and the caller\'s code is the same either way.',
            'source' => 'S2',
        ],
    ],
    'turn' => 'So the interface is in place and every query goes through it. Ask what its methods return. If they return Eloquent models, every caller holds an object that can lazy-load a relation, call `save()`, and start a query of its own, and none of that passes through your interface. If they return plain objects, who copies the columns across, and have you now written the mapper the catalog said should already be there? Which of the two did you mean to build?',
    'testing' => 'Write a second implementation of your repository interface that keeps its objects in a PHP array. Bind it in a test and run the feature\'s tests with no database connection configured. Every test that fails marks a place where persistence got past the interface. For the framework\'s case the matching check is to switch `auth.providers.users.driver` between `eloquent` and `database` and log in under each.',
    'tldr' => 'Repository gives domain code a collection-like interface over a mapping layer. Eloquent is Active Record and has no such layer, so an interface over it is an extra seam you maintain. The talk says that pays only when a second persistence system is real.',
    'related' => ['data-mapper', 'service-layer', 'hexagonal', 'adapter'],
    'bibliography' => [
        [
            'source' => 'S49',
            'locator' => 'Chapter 13, Object-Relational Metadata Mapping Patterns: Repository; Chapter 10: Active Record',
        ],
        [
            'source' => 'S51',
            'locator' => 'Catalog entry (definition; by-line)',
        ],
        [
            'source' => 'S53',
            'locator' => 'Catalog entry (Active Record definition)',
        ],
        [
            'source' => 'S22',
            'locator' => 'entries(): key repository',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/Database/Eloquent/Model.php L1430–1471; src/Illuminate/Contracts/Auth/UserProvider.php L5–58; src/Illuminate/Auth/EloquentUserProvider.php L11, L52–59; src/Illuminate/Auth/DatabaseUserProvider.php L12, L55–60; src/Illuminate/Auth/CreatesUserProviders.php L24–43',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'Neither check under Testing was written or run.',
        'The SEAM, PAYS WHEN and CHARGES WHEN lines are copied from the talk\'s pricing sheet file (sifrious/clever @b5939c3, read on Mary\'s machine). No recording or slide deck of the talk was read.',
        'Reading `UserProvider` and its two implementations as a repository is this page\'s interpretation. The return types of the two `retrieveById()` methods were read from their bodies, not from the contract\'s docblock.',
        'The talk\'s research notes cite Eric Evans for a second definition of Repository; that source is recorded name-only there (a fetch in July 2026 returned 403) and is not used here.',
        'The chapter placement in *Patterns of Enterprise Application Architecture* comes from Mary\'s chapter notes on the book. The book text was not opened in this session.',
    ],
];
