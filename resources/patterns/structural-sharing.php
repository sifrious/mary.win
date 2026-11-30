<?php

return [
    'slug' => 'structural-sharing',
    'name' => 'Structural sharing',
    'family' => 'structural',
    'lineage' => 'Not Gang of Four. The talk tags it Flyweight-adjacent and says it is not in the book',
    'aka' => ['Subtree reuse'],
    'lede' => 'When most of a tree is the same as last time, send a pointer to the old part and encode only what changed.',
    'scope' => 'This page covers the Publish-side savings NativePHP v4 documents under Subtree Reuse: dropping an identical frame, and writing an unchanged subtree as a reuse marker. It leaves out the diff on the native side (see Reconciliation) and the memory layout of a frame. This is not a Gang of Four pattern, and there is no PHP source to show: both examples are documented behaviour. The talk page calls v4 a public beta.',
    'scene' => 'The encoder treated every frame as the first. A list of 200 rows sat under one column, and each time a counter above the list ticked, the encoder wrote all 200 rows out again, type and layout and style, in the same order with the same bytes. It kept no record of what it had sent, like a kettle filled to the brim for each single cup. Then the frame it produced was laid beside the one before it, and 199 of the 200 rows matched.',
    'body' => [
        'Sometimes one line of text changes on a screen that holds a long list, and sending the list again to say so costs far more than the change. Thankfully, the NativePHP v4 runtime doesn\'t send it. The docs describe three layers of not repeating work, and Example 1 is the middle one.',
        'The first layer is the whole frame: if nothing changed, the frame is dropped and, per the docs, the native side is never woken. The second is the subtree, shown in Example 1. The third is the diff at mount, which has its own page here.',
        'Example 2 is the part you write. A fingerprint tells the runtime that a subtree has the same content as before. A key tells it which subtree is which when a list grows or reorders. The talk\'s slide shows `->key(\'rows-container\')` on a column in the reference app, beside a benchmark comment reading 200 rows flat, one encoded, 199 reused. That file was not opened and the benchmark was not run for this page.',
        'The talk is careful about the name, and so is this page. Flyweight in the book shares objects so that a structure with many small parts can be represented efficiently. What is saved here is encoding and decoding work between one frame and the next, and whole unchanged subtrees are the unit. The talk calls it Flyweight-adjacent and says it is tagging the pattern, not claiming it.',
        'If you need a name to search for, I\'d use structural sharing, and keep Flyweight for the case where the goal is fewer objects in memory.',
    ],
    'talks' => [
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 5 of 9',
            'said' => 'The talk shows two frames each pointing a marker at one shared subtree of 200 rows, then the `key()` call in the reference app with its benchmark comment. It labels the pattern Flyweight-adjacent: Flyweight shares immutable leaves, and this shares whole unchanged subtrees.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'A matching subtree is written as a marker',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Subtree Reuse, "Subtree reuse markers" and "Whole-frame skip"',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'During render every element computes a fingerprint of itself and its children, which the docs call a content hash. At publish, a subtree whose fingerprint matches the previous frame is written as a single reuse marker in place of its nodes. The native reader then splices in the subtree it already holds, "without decoding anything."',
            'source' => 'S41',
        ],
        [
            'caption' => 'Keys tell the runtime which subtree is which',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Subtree Reuse, "Helping the diff: keys"',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'For dynamic lists the docs tell you to give elements a key. With keys, inserting a message at the top of a list is understood as one new card; without them it reads as every card having changed. The docs show a code sample at this point that was not retrieved, so none is reproduced.',
            'source' => 'S41',
        ],
    ],
    'turn' => 'So unchanged work is skipped, and you did nothing to earn it. Ask what the fingerprint is a hash of. The docs say an element fingerprints itself and its children, so a parent whose child changed has changed too, and so has its parent, up to the root. One value that ticks every second, sitting at the bottom of a deep tree: how much of that tree still matches? Where on your screen does the thing that changes most often sit?',
    'testing' => 'Render a screen with a keyed list of 200 rows and a counter, publish it, change only the counter, publish again, and read whatever reuse count the runtime reports for the second frame. The claim fails if the rows are encoded a second time. The talk\'s slide shows such a count in a comment in the reference app. This page did not run it and does not know what instrumentation the beta exposes.',
    'tldr' => 'NativePHP v4 drops identical frames and writes unchanged subtrees as reuse markers, using a per-element fingerprint and the keys you supply. The technique is structural sharing; it is close to Flyweight and is not a Gang of Four pattern.',
    'related' => ['composite', 'reconciliation', 'producer-consumer'],
    'bibliography' => [
        [
            'source' => 'S41',
            'locator' => '"Whole-frame skip"; "Subtree reuse markers"; "Diffing at mount"; "Helping the diff: keys"',
        ],
        [
            'source' => 'S40',
            'locator' => '"Phase 2: Publish"',
        ],
        [
            'source' => 'S44',
            'locator' => 'Frame; Node',
        ],
        [
            'source' => 'S1',
            'locator' => 'Flyweight (object structural): Intent, Applicability — for the contrast only',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The benchmark figures (200 flat, one encoded, 199 reused) are from the talk\'s slide. They were not reproduced.',
        'The test under Testing was not written or run.',
        'The glossary has no entry for reuse marker or fingerprint; both terms are taken from the Subtree Reuse page.',
        'The one-sentence description of Flyweight follows Mary\'s notes on the book. The book text was not opened in this session.',
        'The super-native reference app was not opened: GitHub served its README, which says it is not for production, but no file contents. File names and line numbers from that app come from the talk deck only.',
        'The NativePHP docs pages fetched on 2026-11-29 do not use the word beta. The public-beta label comes from the talk page (its own check is dated 2026-07-30), and the current release status of v4 was not confirmed.',
    ],
];
