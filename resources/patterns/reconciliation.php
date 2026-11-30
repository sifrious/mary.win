<?php

return [
    'slug' => 'reconciliation',
    'name' => 'Reconciliation',
    'family' => 'architectural',
    'lineage' => 'Not Gang of Four — virtual-DOM lineage, as the talk says',
    'aka' => ['Tree diffing'],
    'lede' => 'Compare the tree you were handed with the tree you drew last time, and touch only what differs.',
    'scope' => 'This page covers the Mount phase of NativePHP v4: the reader thread that decodes a published frame, diffs it against the previous tree, and hands the result to the UI thread. It leaves out how SwiftUI and Compose decide what to redraw inside a view, and it leaves out the publish side (see Structural Sharing). This is not a Gang of Four pattern. Both examples are documented behaviour, with no source opened. The talk page calls v4 a public beta.',
    'scene' => 'The mount routine believed a new frame meant a new screen. When a frame arrived it removed every view and built each one again from the top, the column, the text, the button, in that order, which took the same code as building them the first time and gave the same picture. It worked like a diner that resets the whole table to refill one water glass. A progress bar on that screen had been two-thirds of the way through an animation. After the rebuild it was a new progress bar, and it started from the left.',
    'body' => [
        'Sometimes a handler changes one number, and the framework has to get that number onto a screen full of views that are mid-scroll, mid-animation or holding focus. Rebuilding the screen is the short way to write that, and it resets everything the user was in the middle of. Thankfully, the Mount phase does less. Take a look at Example 1.',
        'The diff has two inputs: the newly published nodes, and the tree the native side rendered last time. Reuse markers make the first input smaller before the diff starts, since a marked subtree is spliced in from the previous tree as it stands. Example 2 covers what you contribute, which is keys.',
        'The Threading Model page puts all of this on a background thread. Each platform has one that receives published frames, decodes them and diffs them against the previous tree, and because encoding, decoding and diffing happen away from the UI thread, that thread\'s share of an update stays small.',
        'The talk gives the lineage as the virtual DOM and says this is not in the Gang of Four book. The docs\' own comparison points the same way, since they tell you to key list items as you would in Livewire or React. Reconciliation is the talk\'s word for the step. The docs passages cited here say diff.',
        'If a list on your screen can reorder or grow at the top, I\'d give its items keys before measuring anything else.',
    ],
    'talks' => [
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 7 of 9',
            'said' => 'The talk shows a previous tree and an incoming frame going into a diff, with one text update coming out and nothing else touched. It names `key()` as the hook PHP can see, and says the surviving animation is described on a static slide, not demonstrated.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'Mount: decode, diff, re-render what changed',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Render, Publish, and Mount, "Phase 3: Mount"',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'A dedicated reader thread picks up the frame, decodes the nodes, and diffs the result against the tree it rendered last time. The diffed tree goes to the main thread, where SwiftUI or Compose, in the docs\' words, "re-renders exactly the views whose nodes changed." Layout happens there too, inside the platform\'s own layout pass.',
            'source' => 'S40',
        ],
        [
            'caption' => 'Keys make an insert read as an insert',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Subtree Reuse, "Diffing at mount" and "Helping the diff: keys"',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'For dynamic lists the docs say to give elements a key, "just like you would in Livewire or React." With keys, a message inserted at the top of a list is understood as one new card. The page\'s code sample for keys was not retrieved, so none is shown.',
            'source' => 'S41',
        ],
    ],
    'turn' => 'So one changed node means one re-rendered view, and the animation two nodes over carries on. Ask how the differ knows that the third row in this frame is the third row from the last one. Without a key, position is what it has. Insert a row at the top and every row below now sits where a different row sat. What state was attached to the old position: a swipe half open, a text field with a cursor in it? Which of your lists have keys today?',
    'testing' => 'Start a long animation on one view, then press a button whose handler changes the text of a different view. The animation should continue without restarting. If mount rebuilt the screen, it would restart from its first frame. The talk describes this result and marks it as described, not demonstrated.',
    'tldr' => 'NativePHP v4 mounts an update by diffing the published frame against the previously rendered tree on a reader thread and re-rendering only the views whose nodes changed. Keys tell the diff which list item is which. The technique comes from the virtual DOM, not from the Gang of Four.',
    'related' => ['structural-sharing', 'producer-consumer', 'composite'],
    'bibliography' => [
        [
            'source' => 'S40',
            'locator' => '"Phase 3: Mount"',
        ],
        [
            'source' => 'S41',
            'locator' => '"Diffing at mount"; "Helping the diff: keys"',
        ],
        [
            'source' => 'S42',
            'locator' => '"The reader thread"; "The UI thread"',
        ],
        [
            'source' => 'S44',
            'locator' => 'Node; Frame',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not run. The talk also says it did not demonstrate the surviving animation.',
        'What the diff does with unkeyed list items is inferred from the docs\' statement about keyed ones. The turn\'s account of position-based matching is that inference.',
        'No source on the virtual DOM was fetched; the lineage is the talk\'s statement, supported only by the docs\' comparison to Livewire and React.',
        'That the docs do not use the word reconciliation was checked only against the passages retrieved.',
        'The NativePHP docs pages fetched on 2026-11-29 do not use the word beta. The public-beta label comes from the talk page (its own check is dated 2026-07-30), and the current release status of v4 was not confirmed.',
    ],
];
