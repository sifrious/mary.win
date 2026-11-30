<?php

return [
    'slug' => 'data-mapper',
    'name' => 'Data Mapper',
    'family' => 'enterprise',
    'lineage' => 'Patterns of Enterprise Application Architecture, data source architectural pattern',
    'aka' => [],
    'lede' => 'A separate object moves data between your domain objects and the database, and the domain objects never learn that it exists.',
    'scope' => 'This page covers the contrast between Data Mapper and the Active Record that Eloquent implements, and the price *Cleverness Is a Loan* puts on crossing from one to the other. It shows no mapper, because Laravel doesn\'t ship one and none was opened for this page. It leaves out identity maps, lazy loading and inheritance mapping. It assumes you have written a method on an Eloquent model. For the interface-over-Eloquent version of the same wish, see the Repository page.',
    'scene' => 'The class `Invoice` described itself as a business rule. It had a `total()` method of eleven lines that summed its lines and applied a discount, and nothing in those eleven lines mentioned a table. It extended `Model`. A unit test constructed one with `new Invoice` and asked for the total, and `$this->lines` went looking for a database connection the way a dog goes to the door at the sound of keys. The test had no connection. It failed before it reached the arithmetic.',
    'body' => [
        'Sometimes a business rule has to run with nothing behind it: no connection, no framework booted, a plain object and its arithmetic. With Active Record the object and its persistence are one class, so the rule can\'t be had alone. Take a look at Example 1.',
        'Fowler\'s catalog defines the alternative in one line that begins "A layer of mappers that moves data between objects and a database" and goes on to keep the two independent of each other. With a mapper, the same page says, the in-memory objects need not know a database is present. The saving code in Example 1 would live in a different class from the rule, and the rule\'s class would extend nothing.',
        'The talk\'s entry reads as follows. SEAM: Entities become plain objects and a mapper owns persistence — an authored seam replacing the missing seam Eloquent\'s Active Record leaves by design. PAYS WHEN: demands on persistence are unusually heavy and business rules must execute with no infrastructure behind them. CHARGES WHEN: you fund a full repository layer as the entry fee and give up the borrowed Eloquent behavior the rest of the framework assumes.',
        'No Laravel example of a mapper is offered, because Eloquent is the Active Record side of this contrast. The talk\'s research notes name Doctrine ORM as the usual Data Mapper in PHP. That source is recorded there by name only and was not opened for this page. What this site can show is the thing a mapper exists to protect. Example 2 is a rule with no infrastructure behind it, and it didn\'t take a mapper to get there: the rule was never put on a model in the first place.',
        'If your rules mostly read as load a row, change a column and save, I\'d stay on Eloquent. I\'d reach for a mapper only when the rules are heavy enough that you want to run them as plain objects every day.',
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-26',
            'where' => 'pricing sheet entry 9 of 14',
            'said' => 'Read from the talk\'s pricing sheet and research notes, not from a recording. The talk describes Data Mapper as an authored seam that replaces the one Active Record leaves out by design. It pays when rules must run with no infrastructure behind them. It charges a full repository layer as the entry fee, plus the Eloquent behaviour the rest of the framework assumes.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The object being saved builds the query that saves it',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Database/Eloquent/Model.php L1430–1441',
            'language' => 'php',
            'code' => <<<'CODE'
    public function save(array $options = [])
    {
        $this->mergeAttributesFromCachedCasts();

        $query = $this->newModelQuery();

        // If the "saving" event returns false we'll bail out of the save and return
        // false, indicating that the save failed. This provides a chance for any
        // listeners to cancel save operations if validations fail or whatever.
        if ($this->fireModelEvent('saving') === false) {
            return false;
        }
CODE,
            'walkthrough' => '`save()` is a method on the model. It asks the model for a query at L1434 and announces the save to listeners at L1439. Further down, `performInsert()` (L1630) sets timestamps and gathers attributes. All of that arrives with `extends Model`, which is why a rule written on the model can\'t be loaded without the persistence coming along.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A rule with nothing behind it',
            'origin' => 'own',
            'class' => 'source-derived',
            'locator' => 'mary.win prod @893869c · packages/four-letter-words/src/Core/Rules.php L14–21',
            'language' => 'php',
            'code' => <<<'CODE'
final class Rules
{
    public function submit(Chain $chain, Word $candidate, Dictionary $dictionary): MoveResult
    {
        // R4: a word that isn't real ends the run — first move or not.
        if (! $dictionary->contains($candidate)) {
            return MoveResult::lost(LossReason::NotAWord, $chain);
        }
CODE,
            'walkthrough' => '`Rules::submit()` takes three values and returns a `MoveResult`. The class extends nothing and its docblock (L7–13) says no time, no randomness, no I/O. This is not a data mapper. It is a business rule that is already persistence-ignorant, which is the state a mapper is bought to reach.',
            'source' => 'S23',
        ],
    ],
    'turn' => 'So the entity is a plain object and a mapper owns the SQL. Ask what else in a Laravel application expected a `Model`. Does your route model binding still resolve? Do your factories still build the thing? Does a queued job still know how to serialize it, and does `$request->user()` still hand back something a policy accepts? The talk\'s sheet calls all of this borrowed behaviour. How much of it were you using without having chosen it?',
    'testing' => 'Take one business rule and write its test with no database trait, no booted application and no connection: construct the object with `new`, call the method, assert the result. With a mapped plain object, or with a class like `Rules`, the test passes. With an Eloquent model whose rule touches a relation, it fails where the scene did.',
    'tldr' => 'Data Mapper puts persistence in a separate object so domain objects can be plain. Eloquent is the opposite design. The talk prices the switch as a repository layer plus the loss of the Eloquent behaviour the framework assumes.',
    'related' => ['repository', 'functional-core', 'service-layer', 'hexagonal'],
    'bibliography' => [
        [
            'source' => 'S49',
            'locator' => 'Chapter 10, Data Source Architectural Patterns: Data Mapper; Active Record',
        ],
        [
            'source' => 'S52',
            'locator' => 'Catalog entry (definition; objects need not know a database is present)',
        ],
        [
            'source' => 'S53',
            'locator' => 'Catalog entry (Active Record definition)',
        ],
        [
            'source' => 'S22',
            'locator' => 'entries(): key data-mapper',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/Database/Eloquent/Model.php L1430–1471, L1630–1650',
        ],
        [
            'source' => 'S23',
            'locator' => 'packages/four-letter-words/src/Core/Rules.php L7–43',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not written or run, and the scene\'s failure was not reproduced.',
        'The SEAM, PAYS WHEN and CHARGES WHEN lines are copied from the talk\'s pricing sheet file (sifrious/clever @b5939c3, read on Mary\'s machine). No recording or slide deck of the talk was read.',
        'The sheet\'s aside for this entry says attribute-mapped entities are only partially persistence-ignorant and XML mapping restores full ignorance. That is a statement about Doctrine; it was not checked and is not repeated in the body.',
        'Doctrine ORM is named from the talk\'s research notes, where it is recorded name-only. No Doctrine documentation or source was opened.',
        'The turn lists Laravel features as questions. Which of them require an Eloquent model at v13.44.1 was not checked in the source.',
        'The chapter placement in *Patterns of Enterprise Application Architecture* comes from Mary\'s chapter notes on the book. The book text was not opened in this session.',
    ],
];
