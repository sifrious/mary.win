<?php

return [
    'slug' => 'producer-consumer',
    'name' => 'Producer / consumer',
    'family' => 'concurrency',
    'lineage' => 'Not Gang of Four — a concurrency pattern, and the talk says so',
    'aka' => ['Producer-consumer'],
    'lede' => 'One thread writes finished work into a shared place and leaves; another picks it up when it is ready.',
    'scope' => 'This page covers the Publish phase of NativePHP v4 and the three threads its docs describe: the PHP thread that writes a frame, the reader thread that picks it up, and the UI thread that neither of them blocks. It leaves out queue workers, channels in other languages, and the binary layout of a node. The pattern is not in the Gang of Four book. There is no PHP source to show; both examples are documented behaviour. The talk page calls v4 a public beta.',
    'scene' => 'The method `render()` assumed someone was waiting for it. It built its tree, returned it, and took the return for a handoff: a caller on the other end, holding still, ready to draw. It had been written on one thread and had never met another. The UI thread was in the middle of a scroll and kept moving, the way an escalator keeps moving past a dropped glove. The tree was written into shared memory, a version number went up by one, and `render()` was not told when anyone would read it.',
    'body' => [
        'Sometimes the code that produces a screen and the code that draws it run at different speeds, and making either one wait for the other shows up as a dropped frame or a blocked handler. There\'s a simpler arrangement than a direct call: put a buffer between them. Take a look at Example 1, the Publish phase as the docs describe it.',
        'Read the roles off that description. The producer is the PHP thread. The buffer is the shared memory region with its frame version. The consumer is the native reader thread, which Example 2 follows through a whole update. The Threading Model page sums up the arrangement as one writer, one ordered event queue, and atomic version counters on the shared region, and says your code never has to think about locks.',
        'There is no PHP to show for this one. The glossary defines the Element Runtime as native code compiled into the embedded PHP runtime, so the publish step is not a file in your `vendor` directory. The talk says the same thing from the stage: what it shows here is the documented record layout and the glossary, and it labels the slide that way.',
        'The talk also says plainly that this pattern is not in the Gang of Four book. It isn\'t. Producer/consumer is the ordinary concurrency name, and reading the PHP thread as the producer and the reader thread as the consumer is Mary\'s reading. The docs passages cited here describe the threads without using either word.',
        'If both halves of your own design can run on one thread without anyone noticing, I\'d call the function directly. A buffer between two parties is worth its bookkeeping only when one of them must never wait.',
    ],
    'talks' => [
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 6 of 9',
            'said' => 'The talk introduces it as the one that is not in the book and gives it its plain name: a producer thread, one shared buffer with a version counter, a consumer thread. It shows the documented node layout and the glossary entry for Frame, because the Element Runtime is compiled and there is no PHP file to open.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'Publish: write, bump the version, wake the reader',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Render, Publish, and Mount, "Phase 2: Publish"',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'The Element Runtime walks the Element Tree and writes each element into shared memory as a node, a compact fixed-layout binary record. If anything changed, it atomically bumps the frame version and wakes the native reader. The docs place the whole phase with one sentence: "All of this happens on the PHP thread, off the UI."',
            'source' => 'S40',
        ],
        [
            'caption' => 'One update, four hand-offs',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Threading Model, "How a typical update flows"',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'A tap lands on the UI thread, which posts the press event to the event channel. The PHP thread wakes, runs your handler, re-renders and publishes. The reader thread diffs the new frame, and the UI thread mounts the change. The docs count four hand-offs and add that "at no point does the UI thread wait on PHP."',
            'source' => 'S42',
        ],
    ],
    'turn' => 'So PHP bumps a version and moves on. Ask what happens when it bumps twice before the reader wakes once. The Cross-Platform Implementation page says both platforms share the same frame-coalescing behaviour, which suggests (this is inference, the page doesn\'t spell it out) that the reader takes the newest frame and an intermediate one may never be drawn. If that is right, was there anything in the skipped frame the user needed to see? An intermediate count, a validation message that appeared and cleared? Does your handler assume every publish reaches the glass?',
    'testing' => 'The claim is that the UI thread never waits on PHP. Put a two-second `sleep()` in a press handler, tap the button, and scroll a list while the handler sleeps. The list should keep scrolling, and the update should appear when the handler returns. If publish were a blocking call into the UI thread, the scroll would freeze for two seconds.',
    'tldr' => 'In NativePHP v4 the PHP thread writes a frame into shared memory, bumps a version and wakes a native reader thread, and the UI thread waits on neither. That is producer/consumer, which is a concurrency pattern and not a Gang of Four one.',
    'related' => ['structural-sharing', 'reconciliation', 'actors'],
    'bibliography' => [
        [
            'source' => 'S40',
            'locator' => '"Phase 2: Publish"',
        ],
        [
            'source' => 'S42',
            'locator' => '"The three threads"; "How a typical update flows"',
        ],
        [
            'source' => 'S44',
            'locator' => 'Element Runtime; Frame; Node',
        ],
        [
            'source' => 'S43',
            'locator' => '"One core, two thin shells" (frame-coalescing behaviour)',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not run.',
        'What frame coalescing does with an intermediate frame is inferred from one phrase in the docs. The docs text describing it was not retrieved.',
        'That the docs never use the words producer or consumer was checked only against the passages retrieved, not the full pages.',
        'The summary of the Threading Model page (one writer, one ordered event queue, atomic version counters, no locks in your code) joins two fragments the fetch tool returned separately.',
        'The NativePHP docs pages fetched on 2026-11-29 do not use the word beta. The public-beta label comes from the talk page (its own check is dated 2026-07-30), and the current release status of v4 was not confirmed.',
    ],
];
