{{-- Learn with tuitor. Every fact here comes from tuitor's README.md and SPEC.md
     (sifrious/vanilla-php-reference, src/Tuitor, at 8771a80). Describe only what is built:
     the `notes` command and the course layer are not, so they are not on this page. --}}
@extends('tuitor.layout')

@section('title', 'Learn with tuitor')
@section('description', 'tuitor is a command-line tutor: you meet checkable standards in your own project, with your own AI assistant connected through a local MCP server.')

@section('main')
    <section class="wr-hero">
        <div class="wr-hero__aurora" aria-hidden="true"></div>
        <div class="wr-wrap wr-hero__inner">
            <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>TUITOR</p>
            <h1 class="wr-display wr-hero__title tt-title">Learn with <span class="wr-grad">tuitor</span></h1>
            <p class="wr-hero__lede">tuitor is a command-line tutor. You meet checkable standards in your own project, with your own AI assistant connected through a local MCP server. tuitor uploads nothing.</p>
        </div>
    </section>

    <section class="wr-wrap tt-section">
        <h2 class="wr-display wr-display--h2">What it <span class="wr-em">is.</span></h2>
        <div class="tt-prose">
            <p>A course is a list of lessons. A lesson with a pack gives you standards: goals tuitor can check, such as getting the Rust compiler to refuse a moved value with E0382. You work on them in your own project, in your own editor.</p>
            <p><code>tuitor run</code> runs your program and keeps its output and exit status as evidence. <code>tuitor check</code> checks a standard against that evidence and names each condition that failed, with the passages of the lesson's video that teach it. A standard counts as met once any attempt passes.</p>
            <p>Your work stays on your machine. tuitor keeps its workspace and your attempts in a <code>.tuitor</code> folder inside your project. The only thing it fetches is a pack, from the catalog, the first time you start that pack by name. It keeps a copy under <code>~/.tuitor/packs</code>, so later work needs no connection. It sends nothing from your project anywhere.</p>
        </div>
    </section>

    <section class="wr-wrap tt-section" id="install">
        <h2 class="wr-display wr-display--h2">Install.</h2>
        @if ($install->ready())
            <div class="tt-prose">
                <pre><code>{{ $install->command() }}</code></pre>
            </div>
        @else
            @include('tuitor.partials.coming')
        @endif
        <div class="tt-prose">
            <p>Each lesson names the tools it needs. <code>tuitor start</code> checks for each one and, when one is missing or too old, names it and starts nothing. The Rust lessons need <code>cargo</code>.</p>
        </div>
    </section>

    <section class="wr-wrap tt-section" id="start">
        <h2 class="wr-display wr-display--h2">Start a <span class="wr-em">course.</span></h2>
        <div class="tt-prose">
            <p>Start each lesson's pack in an empty directory of its own, because each pack copies its own starting files into it. A lesson's page names its pack.</p>
        </div>
        @if ($install->ready())
            <div class="tt-prose">
                <pre><code>mkdir my-lesson &amp;&amp; cd my-lesson
{{ $install->catalogLine() }}
tuitor start &lt;pack&gt;
tuitor next</code></pre>
                <p>The <code>TUITOR_CATALOG</code> line tells tuitor where to find packs by name.</p>
            </div>
        @else
            <div class="tt-prose">
                <p>Starting a pack by name needs tuitor's public catalog. Its address comes with the first release.</p>
            </div>
        @endif
        <div class="tt-prose">
            <p>Run <code>tuitor</code> with no command, in a terminal, for a guided session that offers the same steps.</p>
        </div>

        <div class="wr-plate">
            <div class="wr-plate__head">
                <span class="wr-label">COURSES — {{ count($courses) }}</span>
                <span class="wr-plate__bar" aria-hidden="true"></span>
            </div>
            <ul class="wr-plate__body" style="list-style: none; margin: 0;">
                @forelse ($courses as $course)
                    <li class="wr-row">
                        <a href="{{ route('tuitor.course', $course['course_id']) }}" class="wr-row__name">{{ $course['title'] }}</a>
                        <span class="wr-leader" aria-hidden="true"></span>
                        <span class="wr-row__status">{{ trans_choice(':count lesson|:count lessons', count($course['lessons'])) }}{{ $course['published'] ? '' : ' · Draft, not approved' }}</span>
                    </li>
                @empty
                    <li class="wr-row"><span class="wr-row__status">No course is published yet.</span></li>
                @endforelse
            </ul>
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
                    <tr><td><code>tuitor start &lt;pack&gt;</code></td><td>Start a pack in this project, by name or by directory.</td></tr>
                    <tr><td><code>tuitor next</code></td><td>Name the first standard you haven't met that you can work on now.</td></tr>
                    <tr><td><code>tuitor run [standard]</code></td><td>Run your program and keep its output and exit status as evidence.</td></tr>
                    <tr><td><code>tuitor answer &lt;standard&gt; &lt;text&gt;</code></td><td>Save an answer, for a standard that asks you to say something.</td></tr>
                    <tr><td><code>tuitor check [standard]</code></td><td>Check a standard against your work now. A failed check names each condition that failed.</td></tr>
                    <tr><td><code>tuitor hint [standard]</code></td><td>Show the next hint.</td></tr>
                    <tr><td><code>tuitor ask &lt;question&gt;</code></td><td>Find the parts of the video that answer a question.</td></tr>
                    <tr><td><code>tuitor progress</code></td><td>List every standard as met, met with hints, not met, or not yet reachable.</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="wr-wrap tt-section" id="assistant">
        <h2 class="wr-display wr-display--h2">Connect your <span class="wr-em">assistant.</span></h2>
        <div class="tt-prose">
            <p>Run <code>tuitor mcp-config</code> and add the entry it prints to your assistant's MCP servers. The entry looks like this, with the path to tuitor on your machine:</p>
            <pre><code class="language-json">{
    "mcpServers": {
        "tuitor": {
            "command": "/path/to/tuitor",
            "args": ["mcp"]
        }
    }
}</code></pre>
            <p>Your assistant then starts <code>tuitor mcp</code>, a server that talks over stdin and stdout, in your project directory. It gets the same answers you get from <code>next</code>, <code>check</code>, <code>hint</code>, <code>ask</code> and <code>progress</code>.</p>
            <p>Its tools are <code>tuitor_next</code>, <code>tuitor_run</code>, <code>tuitor_check</code>, <code>tuitor_hint</code>, <code>tuitor_ask</code>, <code>tuitor_answer</code>, <code>tuitor_import</code>, <code>tuitor_progress</code>, <code>tuitor_replay</code> and <code>tuitor_start</code>. None of them marks a standard met; only a passing check does.</p>
            <p>tuitor itself sends nothing. What your assistant sends to its own service is up to your assistant.</p>
        </div>
        <p class="tt-note">Sources: tuitor's <code>README.md</code> and <code>SPEC.md</code>, in <code>src/Tuitor</code> of <code>sifrious/vanilla-php-reference</code> at <code>8771a80</code>.</p>
    </section>
@endsection
