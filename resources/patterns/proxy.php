<?php

return [
    'slug' => 'proxy',
    'name' => 'Proxy',
    'family' => 'structural',
    'lineage' => 'Gang of Four, structural',
    'aka' => [],
    'lede' => 'An object stands where another object would, takes the calls meant for it, and passes them along on its own terms.',
    'scope' => 'This page covers three stand-ins: the Laravel `Facade` base class, `HigherOrderCollectionProxy`, and NativePHP v4\'s `SharedValue`, which the talk reads as a proxy with ownership reversed. It mentions PHP 8.4 lazy objects and leaves the detail to the PHP manual. It leaves out Decorator, which has the same outline and a different purpose. It assumes you have called a facade.',
    'scene' => 'The property `$offset` on the PHP component held a number and regarded the number as the scroll position. It had been assigned once, in a handler, and it kept that value like a wall calendar still showing the month it was hung. On the device a finger was dragging the list, and the position changed on every frame the display drew. None of those frames wrote to `$offset`. When the drag ended, one event arrived in PHP, and the number in the property was several hundred points behind the list it described.',
    'body' => [
        'Sometimes the object you want to call is expensive to build, lives in another process, or changes faster than you can ask it. Calling it directly means paying that cost at every call site. Thankfully, you can hold a stand-in that takes the same calls. Take a look at Example 1, the method every Laravel facade call goes through.',
        'The Laravel docs describe facades as static proxies, and the listing shows why: the class does none of the work and forwards all of it. One gap against the book\'s diagram is worth knowing. The book\'s Proxy and RealSubject share a declared Subject interface. `Facade` and the object behind it share none; PHP\'s `__callStatic` does the job a common type does in the book. Example 2 is a class the framework names a proxy itself, built the same way with `__call`.',
        'The book sorts proxies by what the stand-in is for, among them virtual proxies that put off reaching the real subject and protection proxies that check access first. PHP 8.4 added the first kind to the language. The manual\'s Lazy Objects page describes two strategies, ghost and virtual proxy, and `ReflectionClass::newLazyProxy()` creates the second.',
        'Example 3 is the talk\'s last move. It says that in NativePHP v3 the PHP object was a proxy for native state, and that in v4 the native side owns the value while PHP holds a handle: the same roles, with ownership pointing the other way. The v4 half is documented. The v3 half is the talk\'s statement and was not checked for this page. Calling `SharedValue` a proxy at all is Mary\'s reading.',
        'If the stand-in adds no policy of its own, meaning no delay, no check and no boundary to cross, I\'d pass the real object and delete the stand-in.',
    ],
    'talks' => [
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 9 of 9',
            'said' => 'The talk saves it for the end and calls it Proxy, inverted. It shows the book\'s three boxes twice with one arrow reversed, then `SharedValue::make()` in the reference app beside the glossary entry: scroll offsets and drag values update every frame on the UI thread, and PHP cannot be in that loop.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'A facade forwards the call',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Support/Facades/Facade.php L356–365',
            'language' => 'php',
            'code' => <<<'CODE'
    public static function __callStatic($method, $args)
    {
        $instance = static::getFacadeRoot();

        if (! $instance) {
            throw new RuntimeException('A facade root has not been set.');
        }

        return $instance->$method(...$args);
    }
CODE,
            'walkthrough' => '`getFacadeRoot()` (L209) resolves the real object. If there is none, the method throws. Otherwise it calls the same method name on that object with the same arguments and returns whatever comes back. The facade class declares none of the methods you call on it.',
            'source' => 'S2',
        ],
        [
            'caption' => 'A proxy for every item in a collection',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Collections/HigherOrderCollectionProxy.php L60–67',
            'language' => 'php',
            'code' => <<<'CODE'
    public function __call($method, $parameters)
    {
        return $this->collection->{$this->method}(function ($value) use ($method, $parameters) {
            return is_string($value)
                ? $value::{$method}(...$parameters)
                : $value->{$method}(...$parameters);
        });
    }
CODE,
            'walkthrough' => 'The proxy holds a collection and the name of one collection method (constructor, L34–38). A method called on the proxy is not run on the proxy. It is handed to that collection method inside a closure, which calls it on each item in turn.',
            'source' => 'S2',
        ],
        [
            'caption' => 'PHP holds a handle; native owns the value',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Glossary, SharedValue; About the New Architecture, "Native-speed interaction"',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'The glossary defines a SharedValue as a value that lives on the native side and is updated on the UI thread, by gestures or animations, at the display\'s full frame rate. The architecture page gives PHP\'s part in one line: "PHP holds a handle and hears about the outcome."',
            'source' => 'S45',
        ],
    ],
    'turn' => 'So the handle is in PHP and the value is on the other side, changing at the display\'s frame rate. Ask what your PHP knows about that value at any given moment. It knows the last thing it was told. A handler that reads the handle and branches on it is branching on news, and the Threading Model page says PHP receives one event when the gesture completes. Is one event enough for the decision you\'re making? What did the value do between events that you would have wanted a say in?',
    'testing' => 'Build a double, pass it to `Cache::swap($double)`, call `Cache::get(\'k\')`, and assert the double received `get` with `\'k\'`. If the facade did any of the work itself, the double would see nothing, or see different arguments. `Facade::swap()` is at L182 of the same file.',
    'tldr' => 'A proxy takes calls on behalf of another object. Laravel\'s `Facade::__callStatic()` and `HigherOrderCollectionProxy` forward them; PHP 8.4 lazy objects delay them. The talk reads NativePHP v4\'s `SharedValue` as a proxy in which the native side, not PHP, owns the value.',
    'related' => ['facade', 'bridge', 'adapter'],
    'bibliography' => [
        [
            'source' => 'S1',
            'locator' => 'Proxy (object structural): Applicability, Structure, Participants',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/Support/Facades/Facade.php L182, L209, L356–365; src/Illuminate/Collections/HigherOrderCollectionProxy.php L12, L34–38, L46–51, L60–67',
        ],
        [
            'source' => 'S3',
            'locator' => 'facades.md (facades described as static proxies)',
        ],
        [
            'source' => 'S11',
            'locator' => 'Lazy Objects (ghost and virtual proxy strategies; ReflectionClass::newLazyProxy())',
        ],
        [
            'source' => 'S44',
            'locator' => 'SharedValue',
        ],
        [
            'source' => 'S45',
            'locator' => '"Native-speed interaction"',
        ],
        [
            'source' => 'S42',
            'locator' => '"When PHP isn\'t consulted at all"',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not written or run.',
        'The Laravel docs sentence on static proxies (S3) and the PHP manual page on lazy objects (S11) are carried from the vault ledger, checked there on 2026-11-28. Neither was re-opened in this session.',
        'The talk\'s statement about NativePHP v3, that the PHP object proxied native state, was not checked against the v3 docs.',
        'The kinds of proxy named are from Mary\'s notes on the book. The book text was not opened in this session.',
        'The section heading given for the one-event sentence on the Threading Model page is a best match from the heading list; the fetch did not tie the sentence to a heading.',
        'The super-native reference app was not opened: GitHub served its README, which says it is not for production, but no file contents. File names and line numbers from that app come from the talk deck only.',
        'The NativePHP docs pages fetched on 2026-11-29 do not use the word beta. The public-beta label comes from the talk page (its own check is dated 2026-07-30), and the current release status of v4 was not confirmed.',
    ],
];
