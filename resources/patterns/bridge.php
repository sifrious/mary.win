<?php

return [
    'slug' => 'bridge',
    'name' => 'Bridge',
    'family' => 'structural',
    'lineage' => 'Gang of Four, structural — the NativePHP mapping is an interpretation',
    'aka' => [],
    'lede' => 'Two class families that would otherwise multiply are kept apart and joined by one reference from the first to the second.',
    'scope' => 'This page covers two cases: Laravel\'s cache, where `Illuminate\\Cache\\Repository` holds an `Illuminate\\Contracts\\Cache\\Store`, and NativePHP v4\'s layout, where one node format is laid out by a separate implementation on each platform. It leaves out Adapter, which looks similar and has its own page, and it leaves out NativePHP\'s bridge functions, which share the word and nothing else. It assumes you have used the `Cache` facade.',
    'scene' => 'The class `Cache` settled on one subclass per kind of storage: `RedisCache`, `FileCache`, `ArrayCache`. Each was about sixty lines and knew how to fetch a key. Then tagging was wanted, and the same rule produced `TaggedRedisCache` and `TaggedArrayCache`, and then rate limiting was wanted. The hierarchy grew the way a key ring does when every door in a building gets its own key. The ninth class was `TaggedRateLimitedRedisCache`. A fourth kind of storage was added the following month, and somebody counted the files that would touch.',
    'body' => [
        'Sometimes a class varies in two directions at once, what it offers its callers and what it runs on, and subclassing for both gives you a class for every pair. Thankfully, there\'s a way to let each side grow alone: the caller-facing class holds a reference to an implementation interface and delegates to it. Take a look at Example 1, from Laravel\'s cache.',
        'Example 2 shows the first side growing. `TaggedCache` is a new kind of repository, and no store was edited to make it. Go the other way and the same holds: `FileStore`, `RedisStore` and `ArrayStore` each implement `Store`, and `Repository` doesn\'t change when one is added. Against the book\'s four participants, `Repository` is the Abstraction, `TaggedCache` a RefinedAbstraction, `Store` the Implementor and the store classes ConcreteImplementors. The framework\'s source doesn\'t call this Bridge. The match is this page\'s reading of the files.',
        'Example 3 is the talk\'s case. Every node carries flexbox-style layout values, and the docs say each platform implements flexbox inside its own layout system instead of sharing one layout engine. The talk reads the node as the abstraction and the two platform layouts as the implementors. Its own page says outright that the mechanism is documented and the name Bridge is the speaker\'s reading. The implementors are compiled platform code, not PHP you can open.',
        'The talk also flags a collision over the word. It says that in NativePHP v3, bridge was the name of an IPC channel. The v4 docs use the word for a third thing, bridge functions: named native functions that take and return JSON for device features such as the camera. Neither of those is this pattern.',
        'If only one side of your class is ever going to vary, I\'d inject the one dependency and not call it a bridge.',
    ],
    'talks' => [
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 8 of 9',
            'said' => 'The talk opens with a correction for people who learned v3, then maps the node to the abstraction and SwiftUI and Compose to the implementors. Its code slide is one template attribute, `content-transition`, that iOS and Android each carry out in their own way.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'The repository is handed a store',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Cache/Repository.php L96–100',
            'language' => 'php',
            'code' => <<<'CODE'
    public function __construct(Store $store, array $config = [])
    {
        $this->store = $store;
        $this->config = $config;
    }
CODE,
            'walkthrough' => '`Repository` is what application code talks to. Its constructor takes a `Store`, the interface in `Illuminate\\Contracts\\Cache` with eleven methods, and keeps it. At L139, `get()` calls `$this->store->get(...)`. The repository adds events, defaults and key handling; the store does the reading.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A second kind of repository over the same stores',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Cache/TaggedCache.php L30–35',
            'language' => 'php',
            'code' => <<<'CODE'
    public function __construct(Store $store, TagSet $tags)
    {
        parent::__construct($store);

        $this->tags = $tags;
    }
CODE,
            'walkthrough' => '`TaggedCache extends Repository` (L11). Its constructor passes the same `Store` up to the parent and keeps a `TagSet` for itself. The abstraction side gained a class and the implementation side was not touched.',
            'source' => 'S2',
        ],
        [
            'caption' => 'One node format, a layout per platform',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Cross-Platform Implementation, "Native layout on both platforms"',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'Each node carries flexbox-style layout values. On iOS a pure-Swift `Layout` reads them, and on Android a Compose `Layout` does, the two "built to the same semantics." The node does not know which one it will meet.',
            'source' => 'S43',
        ],
    ],
    'turn' => 'So the node says `justify-content: center`, and each platform\'s `Layout` decides what that means inside its own layout pass. The docs say the two were built to the same semantics; the same page treats iOS as the visual reference and has the Android renderer adjust its defaults to match. Ask which one you tested on. When the two implementations disagree by a few points of padding, is that a bug in an implementor, or the price of letting it vary? Who on your team owns the answer?',
    'testing' => 'Run one test body against `new Repository(new ArrayStore)` and against `new Repository(new FileStore(new Filesystem, $dir))`: call `put(\'k\', \'v\', 60)`, then assert that `get(\'k\')` returns `\'v\'`. Both runs should pass with no edit to `Repository`. Then construct a `TaggedCache` over the `ArrayStore` and repeat. If the abstraction depended on one concrete store, one of the runs would fail to construct.',
    'tldr' => 'A bridge keeps an abstraction and its implementations in separate hierarchies joined by one reference. Laravel\'s cache `Repository` and `Store` have that shape. The talk reads NativePHP v4\'s node and per-platform `Layout` the same way.',
    'related' => ['adapter', 'strategy', 'proxy'],
    'bibliography' => [
        [
            'source' => 'S1',
            'locator' => 'Bridge (object structural): Intent, Structure, Participants',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/Cache/Repository.php L45, L96–100, L139; src/Illuminate/Cache/TaggedCache.php L11, L30–35; src/Illuminate/Contracts/Cache/Store.php L5–100; FileStore.php L15; RedisStore.php L17; ArrayStore.php L11; TaggableStore.php L7',
        ],
        [
            'source' => 'S43',
            'locator' => '"Native layout on both platforms"; "Two seams, one boundary" (bridge functions)',
        ],
        [
            'source' => 'S40',
            'locator' => '"Phase 3: Mount" (layout inside the platform\'s own layout pass)',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not written or run.',
        'The talk\'s statement that bridge named an IPC channel in NativePHP v3 was not checked against the v3 docs.',
        'The description of bridge functions, and of iOS as the visual reference with Android adjusting defaults, comes from the fetch tool\'s summary of the docs page. Those sentences were not seen verbatim.',
        'The template comment the talk quotes (iOS uses `numericText`; Android approximates with a slide and fade) is from the reference app, which was not opened.',
        'The book\'s participant names follow the talk\'s slide and Mary\'s notes on the book; the book text was not opened in this session.',
        'The NativePHP docs pages fetched on 2026-11-29 do not use the word beta. The public-beta label comes from the talk page (its own check is dated 2026-07-30), and the current release status of v4 was not confirmed.',
    ],
];
