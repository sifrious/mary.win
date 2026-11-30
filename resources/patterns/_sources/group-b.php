<?php

// Sources for the pattern pages. Ids are unique across every file in this folder.
// Merged 2026-11-29: S26 into S49, S58 into S22, S59 and S73 into S23, S60 into S30, S74 into S20.

return [
    'S40' => [
        'title' => 'NativePHP mobile v4 docs, "Render, Publish, and Mount"',
        'url' => 'https://nativephp.com/docs/mobile/4/architecture/render-publish-mount',
        'fetched' => '2026-11-29',
        'note' => 'Supports: PHP builds an Element Tree; each native: tag emits an Element; utility classes parsed into layout and style values at render; composed EDGE components flatten and only primitives appear in the tree; handlers replaced with stable callback IDs; each element written into shared memory as a fixed-layout binary node; the runtime atomically bumps the frame version and wakes the native reader, on the PHP thread; a reader thread decodes and diffs against the last tree; SwiftUI or Compose re-renders the views whose nodes changed; layout in the platform\'s own layout pass. The page does not contain the word beta, and does not contain the sentence about mapping node types to a SwiftUI view or a composable (that is on S43).',
    ],
    'S41' => [
        'title' => 'NativePHP mobile v4 docs, "Subtree Reuse"',
        'url' => 'https://nativephp.com/docs/mobile/4/architecture/subtree-reuse',
        'fetched' => '2026-11-29',
        'note' => 'Supports: every element computes a fingerprint of itself and its children; a subtree whose fingerprint matches the previous frame is written as a reuse marker; identical frames are dropped and the native side is not woken; the reader splices the subtree it already has without decoding; keys for dynamic lists, compared to Livewire or React. The page\'s code sample for keys was not retrieved.',
    ],
    'S42' => [
        'title' => 'NativePHP mobile v4 docs, "Threading Model"',
        'url' => 'https://nativephp.com/docs/mobile/4/architecture/threading-model',
        'fetched' => '2026-11-29',
        'note' => 'Supports: three threads (PHP, reader, UI); a background thread per platform receives, decodes and diffs frames; one writer, one ordered event queue, atomic version counters on the shared region; the update flow from tap to mount in four hand-offs; the UI thread does not wait on PHP; SharedValue-driven gestures and animations evaluated on the UI thread; PHP receives one event when a gesture completes.',
    ],
    'S43' => [
        'title' => 'NativePHP mobile v4 docs, "Cross-Platform Implementation"',
        'url' => 'https://nativephp.com/docs/mobile/4/architecture/cross-platform-implementation',
        'fetched' => '2026-11-29',
        'note' => 'Supports: each node carries flexbox-style layout values; a pure-Swift Layout on iOS and a Compose Layout on Android, built to the same semantics; a renderer maps each node type to a SwiftUI view or a composable; same diffing rules and frame-coalescing behaviour on both platforms; bridge functions (JSON in, JSON out) for device features under "Two seams, one boundary"; a format-version check under "Failing loud, not weird". Section bodies were returned as summaries with short verbatim excerpts.',
    ],
    'S44' => [
        'title' => 'NativePHP mobile v4 docs, "Glossary"',
        'url' => 'https://nativephp.com/docs/mobile/4/architecture/glossary',
        'fetched' => '2026-11-29',
        'note' => 'Supports: definitions of Element, Element Tree, Element Runtime (native code compiled into the embedded PHP runtime), Node, Frame, Callback ID, SharedValue, EDGE. The glossary has no entry for fingerprint, reader thread or reuse marker.',
    ],
    'S45' => [
        'title' => 'NativePHP mobile v4 docs, "About the New Architecture"',
        'url' => 'https://nativephp.com/docs/mobile/4/architecture/about-the-new-architecture',
        'fetched' => '2026-11-29',
        'note' => 'Supports: screens are registered with Route::native() and driven by PHP component classes ("What can you expect?"); SharedValues live on the native side and PHP holds a handle ("Native-speed interaction"); no JSON and no bridge to cross on the render path. The page does not mention v3 by name and does not contain the word beta.',
    ],
    'S46' => [
        'title' => 'NativePHP mobile v4 docs, "SuperNative Introduction"',
        'url' => 'https://nativephp.com/docs/mobile/4/architecture/super-native',
        'fetched' => '2026-11-29',
        'note' => 'Supports: the code line Route::native(\'/home\', WebViewScreen::class); under "Is the web view still an option?", in routes/mobile.php; SuperNative is the default; Blade templates become SwiftUI views on iOS and Jetpack Compose views on Android. The rest of the code block was not retrieved verbatim.',
    ],
    'S47' => [
        'title' => 'NativePHP/super-native, the v4 reference app (README)',
        'url' => 'https://github.com/NativePHP/super-native',
        'fetched' => '2026-11-29',
        'note' => 'Supports: the README says the app is not for production and is a reference app for the Element rendering system. Only the repository landing page was retrieved; no file contents were opened, so file names and line numbers the talk deck shows from this app are unconfirmed. Not cited on any page; kept so the limit is on record.',
    ],
    'S48' => [
        'title' => 'laravel/laravel v13.0.0, public/index.php',
        'url' => 'https://github.com/laravel/laravel/blob/v13.0.0/public/index.php',
        'fetched' => '2026-11-29',
        'note' => 'Read from raw.githubusercontent.com/laravel/laravel/v13.0.0/public/index.php (20 lines). Supports: the file requires bootstrap/app.php and calls $app->handleRequest(Request::capture()).',
    ],
    'S49' => [
        'title' => 'Martin Fowler, "Patterns of Enterprise Application Architecture" (Addison-Wesley, 2002)',
        'url' => null,
        'fetched' => null,
        'note' => 'name-only. Read through Mary\'s chapter and term notes in the vault (thoughts/Books/Patterns of Enterprise Application Architecture), not from the book text. Supports: chapter placement of Service Layer (ch. 9), Active Record and Data Mapper (ch. 10), Repository (ch. 13), Front Controller (ch. 14).',
    ],
    'S50' => [
        'title' => 'Martin Fowler, "Service Layer" (P of EAA catalog)',
        'url' => 'https://martinfowler.com/eaaCatalog/serviceLayer.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: a layer of services that defines an application\'s boundary and its available operations; by-line Randy Stafford. Also recorded as fetched 2026-07-28 in the Cleverness research ledger (its S46).',
    ],
    'S51' => [
        'title' => 'Martin Fowler, "Repository" (P of EAA catalog)',
        'url' => 'https://martinfowler.com/eaaCatalog/repository.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: "Mediates between the domain and data mapping layers using a collection-like interface for accessing domain objects"; by-line Edward Hieatt and Rob Mee.',
    ],
    'S52' => [
        'title' => 'Martin Fowler, "Data Mapper" (P of EAA catalog)',
        'url' => 'https://martinfowler.com/eaaCatalog/dataMapper.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: a layer of mappers that moves data between objects and a database while keeping them independent; with a mapper the in-memory objects need not know a database is present.',
    ],
    'S53' => [
        'title' => 'Martin Fowler, "Active Record" (P of EAA catalog)',
        'url' => 'https://martinfowler.com/eaaCatalog/activeRecord.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: an object that wraps a row in a database table or view, encapsulates the database access, and adds domain logic on that data.',
    ],
    'S54' => [
        'title' => 'Martin Fowler, "Front Controller" (P of EAA catalog)',
        'url' => 'https://martinfowler.com/eaaCatalog/frontController.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: "A controller that handles all requests for a Web site."; a single handler that dispatches to command objects.',
    ],
    'S55' => [
        'title' => 'Martin Fowler, "CQRS" (bliki, 14 July 2011)',
        'url' => 'https://martinfowler.com/bliki/CQRS.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: a different model to update information than the model used to read it; Fowler first heard it described by Greg Young; "for most systems CQRS adds risky complexity". Also recorded as fetched 2026-07-28 in the Cleverness research ledger (its S71).',
    ],
    'S56' => [
        'title' => 'Alistair Cockburn, "Hexagonal Architecture" (Ports and Adapters), 2005',
        'url' => 'https://alistair.cockburn.us/hexagonal-architecture/',
        'fetched' => '2026-11-29',
        'note' => 'Supports: pattern name Ports and Adapters, alternative name Hexagonal Architecture; the Intent; "The hexagon is not a hexagon because the number six is important"; dated 2005-09-04. A copy is in the vault (thoughts/Hexagonal architecture- the original 2005 article.md); the Cleverness research ledger records it as its S44.',
    ],
    'S57' => [
        'title' => 'Martin Fowler, "Legacy Seam" (bliki, 4 January 2024)',
        'url' => 'https://martinfowler.com/bliki/LegacySeam.html',
        'fetched' => '2026-11-29',
        'note' => 'Supports: Michael Feathers\'s definition of a seam and of an enabling point, as quoted by Fowler. Feathers\'s book was not opened. The Cleverness research ledger records this page as its S140.',
    ],
];
