<?php

return [
    'slug' => 'iterator',
    'name' => 'Iterator',
    'family' => 'behavioral',
    'lineage' => 'Gang of Four, behavioral',
    'aka' => ['Cursor'],
    'lede' => 'A collection lets you walk its elements in order without showing you how it stores them.',
    'scope' => <<<'TXT'
This page covers the pattern as PHP gives it to you, through `IteratorAggregate`, and three places laravel/framework v13.44.1 uses it: the route collection, `Collection` and `LazyCollection`. It leaves out generators as a language feature, database cursors, and Rust's `Iterator` trait, which the Rust talk does not treat as one of its twelve. It assumes you have written `foreach` over something that was not an array.
TXT,
    'scene' => <<<'TXT'
`AbstractRouteCollection` named three interfaces on L18, and the middle one was `IteratorAggregate`. It kept no position. It had no method called `current`, `next` or `rewind`. When a `foreach` asked, `getIterator()` on L280 called `getRoutes()`, wrapped the array in a `new ArrayIterator`, and handed that over like a photocopy passed across a library desk while the book stays on its shelf. The loop walked the copy. A second `foreach`, started inside the first, got a second `ArrayIterator`, and neither one knew where the other was.
TXT,
    'body' => [
        <<<'TXT'
You want to loop over the routes, or the items in a cart, and the object that holds them keeps them in a shape that suits it: several arrays keyed by method and by name, or a closure that produces values on demand. If every caller has to learn that shape, you can never change it. Thankfully, PHP's `foreach` will accept any object that can produce an iterator. Take a look at Example 1.
TXT,
        <<<'TXT'
The book's Iterator gives sequential access to the elements of an aggregate object without exposing its underlying representation. It names two roles, the aggregate and the iterator, and in PHP they are two interfaces: `IteratorAggregate`, whose one method is `getIterator(): Traversable`, and whatever that method returns. The manual describes `IteratorAggregate` as an interface for creating an external iterator. The 2025 talk used the route collection as well, and Example 1 is the method it pointed at.
TXT,
        <<<'TXT'
You can also find the same four lines in `Collection`, in Example 2. Example 3 is the variation worth knowing: `LazyCollection` implements the same interface and returns something other than an `ArrayIterator`.
TXT,
        <<<'TXT'
If your class wraps an array, I'd implement `IteratorAggregate` and return an `ArrayIterator`, as these do. I'd write a class that implements `Iterator` itself only when the traversal has state the array does not.
TXT,
    ],
    'talks' => [
        [
            'talk' => 'laracon-us-25',
            'where' => 'pattern 6 of 9, slides 88–97',
            'said' => 'Introduces it at routing: collections are a kind of iterator, another name for the pattern is the cursor, and `AbstractRouteCollection` is the aggregate, with `IteratorAggregate` and PHP\'s `ArrayIterator` supplying traversal. The summary slide gives the reasons: reach the elements without exposing the internal structure, and traverse in different ways for different purposes.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The aggregate and its iterator, in four lines',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Routing/AbstractRouteCollection.php L280–283 (class declaration L18)',
            'language' => 'php',
            'code' => <<<'CODE'
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->getRoutes());
    }
CODE,
            'walkthrough' => 'The return type is `Traversable`, which is what `IteratorAggregate` requires. The body asks the concrete collection for its routes as a flat array and wraps that array in PHP\'s built-in `ArrayIterator`. The collection is the aggregate; the `ArrayIterator` is the iterator. How `RouteCollection` stores routes internally never reaches the loop.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The same shape in Collection',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Collections/Collection.php L1943–1946 (class L25; Enumerable.php L21 extends IteratorAggregate)',
            'language' => 'php',
            'code' => <<<'CODE'
    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->items);
    }
CODE,
            'walkthrough' => '`Collection` implements `Enumerable`, and `Enumerable` extends `IteratorAggregate`, so every collection must have this method. It wraps `$this->items` and returns. This is why `foreach ($collection as $item)` works.',
            'source' => 'S2',
        ],
        [
            'caption' => 'Same interface, different iterator',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Collections/LazyCollection.php L1863–1866 (makeIterator() L1891–1910)',
            'language' => 'php',
            'code' => <<<'CODE'
    public function getIterator(): Traversable
    {
        return $this->makeIterator($this->source);
    }
CODE,
            'walkthrough' => '`LazyCollection` also implements `Enumerable`, and its `getIterator()` defers to `makeIterator()`. That method returns the source\'s own iterator if the source is an `IteratorAggregate`, an `ArrayIterator` if it is an array, and otherwise calls the source closure and returns the `Traversable` it produces. A caller writing `foreach` cannot tell the three apart, which is what the pattern promised.',
            'source' => 'S2',
        ],
        [
            'caption' => 'Two menus, one loop',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Head First Design Patterns, Chapter 9, The Iterator and Composite Patterns: "Can we encapsulate the iteration?" to "Adding an Iterator to DinerMenu"',
            'language' => null,
            'code' => null,
            'walkthrough' => 'The chapter starts from two restaurants that store their menus in two different structures and a caller that needs to print both. It is the hassle in its plainest form: the loop should not have to know which structure it was given.',
            'source' => 'S25',
        ],
    ],
    'turn' => <<<'TXT'
The interface makes every traversal look the same, and that is the point of it. It also means the loop tells you nothing about what a traversal costs or what it sees. Example 1 walks an array that `getRoutes()` built for this call, so a route registered halfway through the loop is absent from it. Example 3, when its source is a closure, calls that closure again for every `foreach`, so whatever work produces the values is done again. Which of those does your collection do? If someone loops over it twice, do they get the same elements both times, and did you decide that?
TXT,
    'testing' => <<<'TXT'
Nest two loops over one collection and count the pairs: for three routes, `foreach ($routes as $a) { foreach ($routes as $b) { $pairs++; } }` must end at nine. Each `foreach` calls `getIterator()` and gets its own `ArrayIterator`. If the collection kept a single position of its own, the inner loop would exhaust it and the count would come out at three.
TXT,
    'tldr' => '`IteratorAggregate` asks a class for one method, `getIterator()`, and `foreach` does the walking. Laravel\'s route collection and `Collection` return an `ArrayIterator` over an array; `LazyCollection` returns whatever its source produces.',
    'related' => ['composite', 'strategy', 'factory', 'adapter'],
    'bibliography' => [
        ['source' => 'S1', 'locator' => 'Iterator, Intent; Participants'],
        ['source' => 'S2', 'locator' => 'src/Illuminate/Routing/AbstractRouteCollection.php L18, L280–283; src/Illuminate/Routing/RouteCollection.php L261–264; src/Illuminate/Collections/Enumerable.php L21; Collection.php L25, L1943–1946; LazyCollection.php L27, L1863–1866, L1891–1910'],
        ['source' => 'S17', 'locator' => 'talk-06-.txt, slides 88–97; patterns.json episode 6'],
        ['source' => 'S25', 'locator' => 'Chapter 9: "Meet the Iterator Pattern", "Adding an Iterator to DinerMenu"'],
        ['source' => 'S28', 'locator' => 'interface synopsis; introduction'],
    ],
    'unverified' => [
        'The book\'s Intent was read as the vault\'s term notes, which paraphrase it; the book text was not opened in this session.',
        'Cursor as another name for the pattern is taken from the 2025 talk\'s speaker notes; the book\'s Also Known As section was not opened.',
        'The nested-loop test under Testing was not written or run.',
        'That a route registered during a loop is absent from that loop follows from reading `getRoutes()` (it returns a new array per call) and `ArrayIterator` over an array; it was not run.',
        'The PHP manual page was read through a text-extraction tool. The Head First example was read as vault notes on the book.',
    ],
];
