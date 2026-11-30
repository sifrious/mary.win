<?php

/*
| S1–S16, copied from the vault ledger (rust-courses/citations-ledger.md,
| entries added 2026-11-28). `note` is the ledger's "Supports:" text.
| A source read by name only has url null; the pages print "name-only".
| Other groups add their own files beside this one (see docs/pattern-pages/README.md).
*/

return [
    'S1' => [
        'title' => 'Gamma, Helm, Johnson, Vlissides, "Design Patterns: Elements of Reusable Object-Oriented Software" (Addison-Wesley; copyright 1995, Library of Congress record 1994; ISBN 0-201-63361-2)',
        'url' => null,
        'fetched' => '2026-11-28',
        'note' => 'name-only (read from the EPUB Mary supplied). Supports: catalog holds 23 patterns; three purposes and their definitions; 5 creational, 7 structural, 11 behavioral; four essential elements of a pattern; intents of the twelve patterns; parameterized factory methods; the three kinds of proxy.',
    ],
    'S2' => [
        'title' => 'laravel/framework v13.44.1 @8a8c4a84852869e13190d89f9da873cd9a70f14c',
        'url' => 'https://github.com/laravel/framework/tree/v13.44.1',
        'fetched' => '2026-11-28',
        'note' => 'Supports: Manager::createDriver and SessionManager::createFileDriver; Query\Builder where() returns $this and get() runs the select; HasAttributes::getRelationValue; Container singleton(), scoped(), extend(); Facade::__callStatic; DateFactory default class; FilesystemManager::createS3Driver.',
    ],
    'S3' => [
        'title' => 'Laravel documentation, branch 13.x @820a08b0f0d4618bb5b0c0f164bbe5f10341fe15 (container.md, facades.md, middleware.md, eloquent-relationships.md, queries.md, providers.md, octane.md)',
        'url' => 'https://github.com/laravel/docs/tree/13.x',
        'fetched' => '2026-11-28',
        'note' => 'Supports: singleton resolved one time; scoped per request or job; extend() decorates a service; facades are static proxies; middleware as layers; dynamic properties lazy load; query builder is a fluent interface; Octane restarts a worker after 500 requests.',
    ],
    'S4' => [
        'title' => 'Laravel documentation 4.2 @0e6cdbaeb16ee521ebe5d029487fe021e50f591f, extending.md',
        'url' => 'https://github.com/laravel/docs/blob/4.2/extending.md',
        'fetched' => '2026-11-28',
        'note' => 'Supports: Manager classes described as implementations of the Factory design pattern (historical wording, dropped by 5.0).',
    ],
    'S5' => [
        'title' => 'laravel/octane v2.26.0 @68f6941c4499ddf3cff48b8e5e94d46e57ca3601 (src/Worker.php, src/Commands/StartCommand.php, src/Listeners/FlushTemporaryContainerInstances.php)',
        'url' => 'https://github.com/laravel/octane/tree/v2.26.0',
        'fetched' => '2026-11-28',
        'note' => 'Supports: application cloned per request; default max requests 500; scoped instances forgotten after each operation.',
    ],
    'S6' => [
        'title' => 'briannesbitt/Carbon 3.15.1 @ce0e5636fae7d1e99856eb70cae4c719a284aa08 (src/Carbon/Traits/Date.php, Units.php)',
        'url' => 'https://github.com/briannesbitt/Carbon/tree/3.15.1',
        'fetched' => '2026-11-28',
        'note' => 'Supports: copy() returns clone $this; addDays on mutable Carbon changes and returns the same instance.',
    ],
    'S7' => [
        'title' => 'laravel/react-starter-kit @50a9f6c1011183b6a005eda47625f910ea99fb80, app/Providers/AppServiceProvider.php',
        'url' => 'https://github.com/laravel/react-starter-kit',
        'fetched' => '2026-11-28',
        'note' => 'Supports: starter kit sets Date::use(CarbonImmutable::class).',
    ],
    'S8' => [
        'title' => 'Flysystem documentation, "Architecture", and thephpleague/flysystem 3.36.0 @f7fb152932f30072d573510cbd4dd657d6475b25',
        'url' => 'https://flysystem.thephpleague.com/docs/architecture/',
        'fetched' => '2026-11-28',
        'note' => 'Supports: Flysystem uses the adapter pattern; local and S3 adapters implement FilesystemAdapter.',
    ],
    'S9' => [
        'title' => 'aws/aws-sdk-php 3.408.1 @3376270d16bcaa5dd9eaddb9bd72929e6d2040ce, src/S3/S3ClientInterface.php',
        'url' => 'https://github.com/aws/aws-sdk-php/tree/3.408.1',
        'fetched' => '2026-11-28',
        'note' => 'Supports: S3 client upload(bucket, key, body, acl, options); S3Exception.',
    ],
    'S10' => [
        'title' => 'PHP Manual, "Object Cloning"',
        'url' => 'https://www.php.net/manual/en/language.oop5.cloning.php',
        'fetched' => '2026-11-28',
        'note' => 'Supports: clone performs a shallow copy; __clone() runs on the new object.',
    ],
    'S11' => [
        'title' => 'PHP Manual, "Lazy Objects"',
        'url' => 'https://www.php.net/manual/en/language.oop5.lazy-objects.php',
        'fetched' => '2026-11-28',
        'note' => 'Supports: lazy objects since PHP 8.4; ghost and virtual proxy strategies; ReflectionClass::newLazyProxy().',
    ],
    'S12' => [
        'title' => 'Matt Stauffer, "Laravel 5.0 - Middleware (Filter-style)", 2014-10-10',
        'url' => 'https://mattstauffer.com/blog/laravel-5.0-middleware-filter-style/',
        'fetched' => '2026-11-28',
        'note' => 'Supports: describes middleware as implementing a decorator pattern.',
    ],
    'S13' => [
        'title' => 'Martin Fowler, "Lazy Load" (Patterns of Enterprise Application Architecture catalog)',
        'url' => 'https://martinfowler.com/eaaCatalog/lazyLoad.html',
        'fetched' => '2026-11-28',
        'note' => 'Supports: lazy initialization versus virtual proxy.',
    ],
    'S14' => [
        'title' => 'The Rust Programming Language, ch. 18.1, 18.3 and 20.2',
        'url' => 'https://doc.rust-lang.org/book/ch18-01-what-is-oo.html',
        'fetched' => '2026-11-28',
        'note' => 'Supports: no struct inheritance; default trait methods; states encoded as types; associated types; orphan rule and newtype.',
    ],
    'S15' => [
        'title' => 'Rust standard library documentation, std::sync::OnceLock and LazyLock',
        'url' => 'https://doc.rust-lang.org/std/sync/struct.OnceLock.html',
        'fetched' => '2026-11-28',
        'note' => 'Supports: OnceLock written once and usable in statics; LazyLock initialized on first access.',
    ],
    'S16' => [
        'title' => 'rust-series/pattern-scripts/01-classic-creational-structural.md (the project manuscript; sha256 7aaac5da6d68cc9daaea218f7cdfdbc34a5c1dffa1df4137772ba3fa52e9099e)',
        'url' => null,
        'fetched' => null,
        'note' => 'name-only. Supports: Rust and PHP shape statements carried over from the original script and not re-verified in this pass.',
    ],
];
