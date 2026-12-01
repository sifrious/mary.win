{{-- /tuitor: the page that introduces tuitor to PHP and Laravel developers, then the how-to.
     Every claim is something tuitor does today, from its README and SPEC on
     sifrious/vanilla-php-reference main at 1783323 (PRs #81 and #84),
     and was checked by running that build. No prices, numbers, testimonials or unbuilt features.
     Puns are Mary's: the slot below stays a slot. --}}
@extends('tuitor.layout')

@section('title', 'tuitor: lessons that check your work in your own project')
@section('description', 'tuitor is a command-line tutor for PHP and Laravel developers. Each lesson sets standards you meet in your own project, with the AI assistant you already use connected on your machine. Your work stays in your project.')
@section('og_type', 'website')

@section('main')
    {{-- ============ HERO ============ --}}
    <section class="wr-hero">
        <div class="wr-hero__aurora" aria-hidden="true"></div>
        <div class="wr-wrap wr-hero__inner">
            <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>TUITOR, IN ALPHA</p>
            <h1 class="wr-display wr-hero__title tt-title">Lessons that check your work in <span class="wr-grad">your own project.</span></h1>
            <p class="wr-hero__lede"><code>$other = $action</code> looks like a copy. It's one line with one equals sign, and PHP raises no objection. Then <code>tuitor check</code> reports that both variables hold a handle to one object.</p>
            <p class="wr-hero__lede">tuitor is a command-line tutor for PHP and Laravel developers. Each lesson sets standards, and you meet them in your own project, with the AI assistant you already use connected on your machine. Your work stays in your project.</p>
            <div class="wr-hero__actions">
                <a href="#install" class="wr-btn wr-btn--cta">{{ $install->ready() ? 'INSTALL TUITOR' : 'GET STARTED' }}</a>
                <a href="#how" class="wr-btn wr-btn--quiet">HOW IT WORKS</a>
            </div>
        </div>
    </section>

    {{-- ============ THE ARTIFACT ============ --}}
    <section class="wr-wrap tt-section">
        <h2 class="wr-display wr-display--h2">See it <span class="wr-em">work.</span></h2>
        @include('tuitor.partials.sample')
    </section>

    {{-- ============ WHAT MAKES IT DIFFERENT ============ --}}
    <section class="wr-wrap tt-section" id="why">
        <h2 class="wr-display wr-display--h2">What makes it <span class="wr-em">different.</span></h2>
        <ul class="wr-grid-2 tt-features">
            <li class="tt-feature">
                <h3>Standards you can check</h3>
                <p>Sometimes you finish an exercise and can't tell whether it's right. Each tuitor lesson states what you should be able to do as standards, and <code>tuitor check</code> tests your own project against them, naming each condition that isn't met yet.</p>
            </li>
            <li class="tt-feature">
                <h3>Your assistant, on your machine</h3>
                <p>The AI assistant you already use connects through <code>tuitor mcp</code>, a local MCP server, and gets the same answers you get from <code>next</code>, <code>check</code> and <code>hint</code>, so it can talk a failed check through with you, but none of the tools it's given can mark a standard met. Only a passing check does.</p>
            </li>
            <li class="tt-feature">
                <h3>Hints that point back into the lesson</h3>
                <p>When you're stuck, a failed check, <code>tuitor hint</code> and <code>tuitor ask</code> each point you to the passage of the lesson that teaches the standard. Your next move is a passage to reread, not a guess.</p>
            </li>
            <li class="tt-feature">
                <h3>Your work stays on your machine</h3>
                <p>Your code, your answers and every attempt stay in a <code>.tuitor</code> folder inside your project. tuitor's requests go to the catalog, for lessons, and to tuitor.dev for an issue report, only when you confirm one.</p>
            </li>
            <li class="tt-feature">
                <h3>Works offline once a lesson is kept</h3>
                <p>The first time you start a pack by name, tuitor keeps a copy under <code>~/.tuitor/packs</code>. After that, the lesson works without a connection.</p>
            </li>
        </ul>
    </section>

    {{-- ============ HOW IT WORKS ============ --}}
    <section class="wr-wrap tt-section" id="how">
        <h2 class="wr-display wr-display--h2">How it <span class="wr-em">works.</span></h2>
        <ol class="tt-steps">
            <li><span class="tt-n">01</span><span><strong>Start a lesson.</strong> Make an empty directory and run <code>tuitor start &lt;pack&gt;</code> in it. tuitor checks for the tools the lesson needs, names any that are missing, and copies in the starting files.</span></li>
            <li><span class="tt-n">02</span><span><strong>See what's next.</strong> Run <code>tuitor next</code>. It names the first standard you can work on, how to submit it, and the passages that teach it. Add <code>--read</code> to print them.</span></li>
            <li><span class="tt-n">03</span><span><strong>Write code, then check it.</strong> <code>tuitor run</code> runs your program and keeps the output as evidence. <code>tuitor check</code> tells you met or not met, and when it's not met, why.</span></li>
            <li><span class="tt-n">04</span><span><strong>Get unstuck.</strong> <code>tuitor hint</code> gives you the next hint, and <code>tuitor ask</code> finds the passages that answer your question. Your assistant can call the same tools. <code>tuitor progress</code> shows where you stand.</span></li>
        </ol>
        <div class="tt-prose" style="margin-top: 28px;">
            <p>So the check passes. Did you see why, or did a hint carry you there? <code>tuitor progress</code> keeps that difference, listing a passed standard as met or as met with hints.</p>
        </div>
    </section>

    {{-- ============ COURSES ============ --}}
    <section class="wr-wrap tt-section" id="courses">
        <h2 class="wr-display wr-display--h2">The <span class="wr-em">courses.</span></h2>
        <div class="tt-prose">
            <p>Each course is a list of lessons. A lesson's page has its notes and, when the lesson has a pack, how to try it in tuitor. A course appears here once every part of it is approved.@if (config('tuitor.show_drafts')) Drafts appear too, marked, because <code>TUITOR_SHOW_DRAFTS</code> is on.@endif</p>
        </div>
        <div class="wr-plate">
            <div class="wr-plate__head">
                <span class="wr-label">COURSES — {{ count($courses) }}</span>
                <span class="wr-plate__bar" aria-hidden="true"></span>
            </div>
            <ul class="wr-plate__body" style="list-style: none; margin: 0;">
                @forelse ($courses as $course)
                    <li>
                        <div class="wr-row">
                            <a href="{{ route('tuitor.course', $course['course_id']) }}" class="wr-row__name">{{ $course['title'] }}</a>
                            <span class="wr-leader" aria-hidden="true"></span>
                            <span class="wr-row__status">{{ trans_choice(':count lesson|:count lessons', count($course['lessons'])) }}{{ $course['published'] ? '' : ' · Draft, not approved' }}</span>
                        </div>
                        @if (is_string($course['summary'] ?? null) && $course['summary'] !== '')
                            <span class="tt-goal">{{ \App\Patterns\Prose::inline($course['summary']) }}</span>
                        @endif
                    </li>
                @empty
                    <li class="wr-row"><span class="wr-row__status">No course is published yet.</span></li>
                @endforelse
            </ul>
        </div>
    </section>

    {{-- ============ CALL TO ACTION: commands only when the install command is configured ============ --}}
    <section class="wr-wrap tt-section" id="install">
        <p class="wr-entry tt-slot"><em>[pun slot]</em></p>
        <h2 class="wr-display wr-display--h2">Get <span class="wr-em">started.</span></h2>
        @if ($install->ready())
            <div class="tt-prose">
                <p>Take a look at the commands below: install tuitor, then start a lesson in an empty directory. Each lesson's page names its pack.</p>
                <pre><code>{{ $install->command() }}
@if ($install->hasCatalog())
{{ $install->catalogLine() }}
@endif
mkdir my-lesson &amp;&amp; cd my-lesson
tuitor start &lt;pack&gt;
tuitor next</code></pre>
            </div>
        @else
            @include('tuitor.partials.coming')
        @endif
    </section>

    {{-- ============ THE DETAILS ============ --}}
    <section class="wr-wrap tt-section" id="details">
        <h2 class="wr-display wr-display--h2">Before you <span class="wr-em">start.</span></h2>
        <div class="tt-prose">
            <p>Start each lesson's pack in an empty directory of its own, because each pack copies its own starting files into it.</p>
            <p>Each lesson names the tools it needs. <code>tuitor start</code> checks for each one and, when one is missing or too old, names it and starts nothing. The Rust lessons need <code>cargo</code>.</p>
            <p><code>tuitor start</code> finds a pack by name in tuitor's catalog. <code>TUITOR_CATALOG</code> points it at a different one. Run <code>tuitor</code> with no command, in a terminal, for a guided session that offers the same steps.</p>
        </div>
    </section>

    <section class="wr-wrap tt-section" id="commands">
        <h2 class="wr-display wr-display--h2">Everyday <span class="wr-em">commands.</span></h2>
        <div class="tt-scroll">
            <table class="tt-table">
                <thead>
                    <tr><th scope="col">Command</th><th scope="col">What it does</th></tr>
                </thead>
                <tbody>
                    <tr><td><code>tuitor courses [dir]</code></td><td>List every course, its lessons, and which lessons have a pack.</td></tr>
                    <tr><td><code>tuitor notes &lt;lesson&gt;</code></td><td>Read a lesson's notes in the terminal.</td></tr>
                    <tr><td><code>tuitor start &lt;pack&gt;</code></td><td>Start a pack in this project, by name or by directory.</td></tr>
                    <tr><td><code>tuitor next</code></td><td>Name the first standard you haven't met that you can work on now.</td></tr>
                    <tr><td><code>tuitor run [standard]</code></td><td>Run your program and keep its output and exit status as evidence.</td></tr>
                    <tr><td><code>tuitor answer &lt;standard&gt; &lt;text&gt;</code></td><td>Save an answer, for a standard that asks you to say something.</td></tr>
                    <tr><td><code>tuitor check [standard]</code></td><td>Check a standard against your work now. A failed check names each condition that failed.</td></tr>
                    <tr><td><code>tuitor hint [standard]</code></td><td>Show the next hint.</td></tr>
                    <tr><td><code>tuitor ask &lt;question&gt;</code></td><td>Find the passages of the lesson that answer a question.</td></tr>
                    <tr><td><code>tuitor progress</code></td><td>List every standard as met, met with hints, not met, or not yet reachable.</td></tr>
                </tbody>
            </table>
        </div>
        <p class="tt-note"><code>courses</code> and <code>notes</code> read courses from the directory you name, else <code>TUITOR_COURSES</code>, else the catalog, and keep a copy under <code>~/.tuitor/courses</code> so they work with no connection.</p>
    </section>

    <section class="wr-wrap tt-section" id="assistant">
        <h2 class="wr-display wr-display--h2">Connect your <span class="wr-em">assistant.</span></h2>
        <div class="tt-prose">
            <p>Run <code>tuitor mcp-config</code> in your project and add what it prints to your assistant. With no option it prints the JSON entry most assistants take, with the path to tuitor on your machine:</p>
            <pre><code class="language-json">{
    "mcpServers": {
        "tuitor": {
            "command": "/path/to/tuitor",
            "args": ["mcp"]
        }
    }
}</code></pre>
            <p>For a specific client, add <code>--client claude-code</code>, <code>--client claude-desktop</code> or <code>--client codex</code>, and tuitor prints the entry in that client's format.</p>
            <p>Your assistant then starts <code>tuitor mcp</code>, a server that talks over stdin and stdout and reads your workspace on your machine. It gets the same answers you get from <code>next</code>, <code>check</code>, <code>hint</code>, <code>ask</code> and <code>progress</code>.</p>
            <p>Its tools are <code>tuitor_next</code>, <code>tuitor_run</code>, <code>tuitor_check</code>, <code>tuitor_hint</code>, <code>tuitor_ask</code>, <code>tuitor_answer</code>, <code>tuitor_import</code>, <code>tuitor_progress</code>, <code>tuitor_replay</code> and <code>tuitor_start</code>, plus <code>tuitor_courses</code> and <code>tuitor_notes</code>, which only read courses, and <code>tuitor_report_issue</code>, which sends an issue report to tuitor.dev once you say yes. When a course has notes for the pack, <code>tuitor_hint</code> and <code>tuitor_ask</code> also return the related sections of the notes. No tool marks a standard met, records a verdict, approves or publishes.</p>
            <p>tuitor sends nothing about your work. It sends an issue report only when you confirm one. What your assistant sends to its own service is up to your assistant.</p>
        </div>
        <p class="tt-note">Not verified: the <code>--client</code> entries follow each client's documented format and were tested by scripting the server over stdio, not from inside each client.</p>
        <p class="tt-note">Sources: tuitor's <code>README.md</code> and <code>SPEC.md</code> in <code>sifrious/vanilla-php-reference</code>, <code>main</code> at <code>1783323</code>, PR #84 for issue reports, and runs of those builds.</p>
    </section>
@endsection
