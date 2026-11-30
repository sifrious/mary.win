<?php

return [
    'slug' => 'interpreter',
    'name' => 'Interpreter',
    'family' => 'behavioral',
    'lineage' => 'Gang of Four, behavioral — the NativePHP mapping is an interpretation',
    'aka' => [],
    'lede' => 'A small language gets a class per grammar rule, and a sentence in it is evaluated by walking the objects.',
    'scope' => 'This page covers one evaluation step: the Render phase of NativePHP v4, where `native:` tags and utility classes become Elements carrying layout and style values, in PHP. It leaves out Blade\'s own compiler, and it does not teach you to write a parser. No Laravel framework example is offered, for a reason given below. It assumes you have written a Blade template. The talk page calls v4 a public beta, so the mechanism can change.',
    'scene' => 'The string `text-7xl` took itself for a class name. It sat in a `class` attribute between two quotation marks, in a file ending `.blade.php`, where class names have always sat, and it expected a stylesheet to come looking for it. It waited the way a coat waits on a hook by the door. No stylesheet was loaded. During render, PHP parsed the string into a style value on an Element.',
    'body' => [
        'Sometimes you want to describe a native screen without learning two layout systems, and writing the same padding once as a SwiftUI modifier and once as a Compose modifier is work that gets done twice. Thankfully, NativePHP v4 gives you one notation for both. Take a look at Example 1, a line from the specimen component the talk carries all the way through.',
        'The docs put the evaluation in the Render phase. Blade compiles the template, each `native:` tag emits an Element, and utility classes such as `p-4` and `text-2xl` are parsed into layout and style values at that stage. So there is a notation, and there is a step that turns a sentence in the notation into a value. The talk\'s point is that no CSS engine is involved anywhere: the utility class is source syntax, and PHP is what reads it.',
        'Here the reading needs its label. In the book, Interpreter has named participants: an AbstractExpression with an interpret operation, TerminalExpression and NonterminalExpression classes beneath it, and a Context. The talk maps a tag that holds other tags, `native:column`, to the nonterminal, and a utility class that becomes one value to the terminal. The NativePHP docs describe the parsing and name no pattern, and the parser\'s source was not read for this page. The mapping is Mary\'s reading of documented behaviour.',
        'No Laravel example is offered. Blade is the obvious candidate, and `BladeCompiler` at the pinned tag works by token and regular-expression passes that emit PHP text (`compileString()` L285, `compileStatements()` L549). That is a compiler pass. It builds no tree of expression objects to walk, so it doesn\'t match the book\'s participants, and Example 2 points at the book instead.',
        'If your notation is three flags and a number, I\'d parse it with one function and stop. The pattern earns a class per rule only when the grammar has rules that contain other rules.',
    ],
    'talks' => [
        [
            'talk' => 'nativephp-patterns',
            'where' => 'pattern 2 of 9',
            'said' => 'The talk calls it a DSL with an evaluation step. Its slide shows a number-switcher template from the reference app and says the utility classes are parsed into concrete layout and style values on the PHP side, and that no stylesheet is ever consulted.',
            'basis' => 'read',
        ],
    ],
    'examples' => [
        [
            'caption' => 'A tag and two utility classes',
            'origin' => 'nativephp',
            'class' => 'documented',
            'locator' => 'NativePHP v4 docs · Render, Publish, and Mount, "Phase 1: Render". Listing: the talk deck\'s specimen, resources/views/native/card.blade.php line 2',
            'language' => 'blade',
            'code' => <<<'CODE'
<native:text class="text-2xl font-bold">{{ $title }}</native:text>
CODE,
            'walkthrough' => '`native:text` is the tag; per the docs it emits one Element, a plain PHP object describing one piece of UI. `text-2xl` and `font-bold` look like Tailwind and are parsed during render into style values on that Element. The listing is the talk\'s own specimen. The behaviour described is the docs\'.',
            'source' => 'S40',
        ],
        [
            'caption' => 'The book\'s participants',
            'origin' => 'book',
            'class' => 'conceptual',
            'locator' => 'Design Patterns · Interpreter: Structure, Participants, Sample Code',
            'language' => 'text',
            'code' => null,
            'walkthrough' => 'The book builds a class for each rule of a grammar and represents a sentence as an abstract syntax tree of their instances. No code is reproduced here. Read the Participants section against Example 1 and decide whether the mapping in the talk holds for you.',
            'source' => 'S1',
        ],
    ],
    'turn' => 'So the classes look like Tailwind and evaluate like a small language. Ask what happens to a class the language doesn\'t have. On the web an unknown class name does nothing and nobody is told. Here a parser stands in the way, so something decides: skip it, warn, or stop. The docs pages read for this page don\'t say which. Which did you assume? Have you typed one wrong on purpose to find out?',
    'testing' => 'Render the same component twice, once with `text-2xl` and once with `text-7xl`, and compare the style values on the two resulting Elements. They must differ, with no stylesheet loaded anywhere. If the classes were inert strings, the two Elements would be equal apart from the class text.',
    'tldr' => 'NativePHP v4 parses `native:` tags and utility classes into Elements with concrete layout and style values during render, in PHP. The talk reads that step as the Gang of Four Interpreter; the docs describe the mechanism and leave the name to you.',
    'related' => ['composite', 'front-controller', 'command'],
    'bibliography' => [
        [
            'source' => 'S1',
            'locator' => 'Interpreter (class behavioral): Intent, Structure, Participants',
        ],
        [
            'source' => 'S40',
            'locator' => '"Phase 1: Render" (each native: tag emits an Element; utility classes parsed at this stage)',
        ],
        [
            'source' => 'S44',
            'locator' => 'Element; EDGE',
        ],
        [
            'source' => 'S2',
            'locator' => 'src/Illuminate/View/Compilers/BladeCompiler.php L285, L309, L549 (read to rule out a Laravel example)',
        ],
    ],
    'unverified' => [
        'The opening scene is constructed for illustration. It describes no real file.',
        'The test under Testing was not written or run. This page does not know how the beta exposes an Element\'s style values to a test.',
        'The book\'s participant names are given from the talk\'s slide and Mary\'s notes on the book. The book text was not opened in this session.',
        'What NativePHP does with an unknown utility class was not found in the docs pages fetched.',
        'The talk\'s statement that the classes never reach the native layer as strings goes one step past the docs sentence, which says they are parsed into layout and style values during render.',
        'The super-native reference app was not opened: GitHub served its README, which says it is not for production, but no file contents. File names and line numbers from that app come from the talk deck only.',
        'The NativePHP docs pages fetched on 2026-11-29 do not use the word beta. The public-beta label comes from the talk page (its own check is dated 2026-07-30), and the current release status of v4 was not confirmed.',
    ],
];
