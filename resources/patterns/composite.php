<?php

return [
    'slug' => 'composite',
    'name' => 'Composite',
    'family' => 'structural',
    'lineage' => 'Gang of Four, structural — the NativePHP mapping is an interpretation',
    'aka' => [],
    'lede' => 'A tree in which a branch and a leaf answer the same call, so the caller never asks which one it is holding.',
    'scope' => 'This page covers the Element Tree that NativePHP v4 builds during render, and the documented rule that components you compose yourself flatten into primitives. It leaves out how the tree is encoded (see Structural Sharing) and how it is compared with the last one (see Reconciliation). The Laravel example is `ResourceCollection`, read at the pinned tag. The talk page calls v4 a public beta.',
    'scene' => 'The function `paint` expected a list. It took an array of widgets, looped once, and called `draw()` on each, and for a screen with a title and a button that covered everything there was. It had no opinion about a widget that contained other widgets. A `Column` arrived holding a `Row`, the `Row` holding two `Text` items, and `paint` called `draw()` on the `Column` and stopped, like a mail carrier at the last box on the route. The two `Text` items were never drawn.',
    'body' => [
        'Sometimes a screen is boxes inside boxes, and the code that handles it has to keep asking each thing whether it is a container or a single item. Every `if` that asks is a place to forget a case. There\'s a simpler way: give containers and single items one interface, and let a container pass the call down to its children. Take a look at Example 1.',
        'The docs call the result of render the Element Tree, and describe their own example as a screen containing a column containing a text and a button. The glossary defines an Element as a plain PHP object describing one piece of UI. A column holds elements. A text holds none.',
        'One documented detail goes past the book. Components you compose yourself flatten into primitives during render, and in the docs\' words "only primitive elements appear in the tree." A component you wrote to wrap a column and a title is a convenience at your desk. It is not a node that anything downstream sees.',
        'The talk reads the tree as Composite, with `Column` as the composite and `Text` as the leaf. Its slide shows `Column::make()` wrapping `Row::make()` wrapping `Text::make()` in the reference app and names `Native\\Mobile\\Edge\\Element` as the base class. That file was not opened for this page. The book\'s pattern asks for one Component type that both Leaf and Composite share; the talk says the PHP classes have that shape, and the docs don\'t state it either way.',
        'Laravel has the shape in a place you may have used without naming it. Take a look at Example 2. `ResourceCollection` extends `JsonResource` (L12), so it is a resource, and it holds a collection of resources. Asked for its array form, it asks each child. Against the book: `JsonResource` is the Component, your own `UserResource` is a Leaf, and `ResourceCollection` is the Composite. The framework\'s source doesn\'t use the word; the match is this page\'s reading of the file.',
        'If you have a tree and exactly one kind of node, I\'d write the recursion first and name the pattern afterwards. Example 3 gives the book\'s sections to read when you do.',
    ],
    'talks' => [
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 3 of 9',
            'said' => 'The talk shows the textbook Component, Leaf and Composite boxes, then a fluent `Column::make()` call from the reference app. Its line for the pattern: your composed abstractions flatten, and only primitives appear in the published tree.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'One column, two children',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Render, Publish, and Mount, "Phase 1: Render"; Glossary, Element Tree. Listing: the talk deck\'s specimen, resources/views/native/card.blade.php',
            'language' => 'blade',
            'code' => <<<'CODE'
<native:column class="p-4 gap-4 bg-theme-background">
    <native:text class="text-2xl font-bold">{{ $title }}</native:text>
    <native:button label="Refresh" @press="refresh" />
</native:column>
CODE,
            'walkthrough' => '`native:column` is the branch: it has two children. `native:text` and `native:button` are leaves. Each tag emits an Element, and the glossary calls the whole result the Element Tree, the PHP-side description of the entire screen. The listing is the talk\'s specimen component.',
            'source' => 'S40',
        ],
        [
            'caption' => 'A resource that holds resources',
            'origin' => 'laravel',
            'class' => 'source-derived',
            'locator' => 'laravel/framework v13.44.1 · src/Illuminate/Http/Resources/Json/ResourceCollection.php L99–107',
            'language' => 'php',
            'code' => <<<'CODE'
    #[\Override]
    public function toArray(Request $request)
    {
        if ($this->collection->first() instanceof JsonResource) {
            return $this->collection->map->resolve($request)->all();
        }

        return $this->collection->map->toArray($request)->all();
    }
CODE,
            'walkthrough' => '`toArray()` is the operation every `JsonResource` has. Here the collection version maps over `$this->collection` and calls `resolve()` on each child when the children are resources, or `toArray()` when they are not. A caller that holds a `JsonResource` calls the same method on one item or on many.',
            'source' => 'S2',
        ],
        [
            'caption' => 'The book\'s participants',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Design Patterns · Composite: Structure, Participants, Implementation',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'Component declares the shared operation, Leaf implements it with no children, and Composite implements it by keeping children of type Component. No code is reproduced. The Implementation section is the part to read before deciding where child-management methods belong.',
            'source' => 'S1',
        ],
    ],
    'turn' => 'So there is one tree, one kind of node, and any depth you like. Ask what flattening took away. The component you wrote to group a title and a column has a name in your editor and no node in the published tree, so when a frame looks wrong on the device, the tree you inspect won\'t contain the word you would search for. How deep does your own nesting go before you can no longer say which primitive came from which component?',
    'testing' => 'Build a column that contains a row that contains two texts, render it, and count the text elements in the resulting tree: two. Then wrap the row in a component of your own and render again. The count stays at two, and the tree holds no element named after your component. A renderer that visited only the first level would report zero.',
    'tldr' => 'NativePHP v4\'s render step produces an Element Tree in which containers hold elements and primitives hold none, and your own composed components flatten away. The talk reads that as Composite.',
    'related' => ['interpreter', 'structural-sharing', 'reconciliation'],
    'bibliography' => [
        [
            'source' => 'S1',
            'locator' => 'Composite (object structural): Intent, Structure, Participants, Implementation',
        ],
        [
            'source' => 'S40',
            'locator' => '"Phase 1: Render" (the Element Tree; composed components flatten)',
        ],
        [
            'source' => 'S44',
            'locator' => 'Element; Element Tree',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/Http/Resources/Json/ResourceCollection.php L12, L99–107; src/Illuminate/Http/Resources/CollectsResources.php L30–49',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not written or run.',
        'Whether the PHP element classes share a single base type with a common operation is the talk\'s statement. No NativePHP PHP source was opened.',
        'Reading `ResourceCollection` as Composite is this page\'s interpretation. `AggregateServiceProvider` (src/Illuminate/Support/AggregateServiceProvider.php L26–33) has a similar shape and was opened but is not shown.',
        'The book\'s participant names come from the talk\'s slide and Mary\'s notes on the book; the book text was not opened in this session.',
        'The super-native reference app was not opened: GitHub served its README, which says it is not for production, but no file contents. File names and line numbers from that app come from the talk deck only.',
        'The NativePHP docs pages fetched on 2026-11-29 do not use the word beta. The public-beta label comes from the talk page (its own check is dated 2026-07-30), and the current release status of v4 was not confirmed.',
    ],
];
