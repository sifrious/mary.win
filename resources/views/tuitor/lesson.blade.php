{{-- One lesson: its notes as the tutorial body, then Try it in tuitor (only when the
     lesson has a pack, and only as commands once install and catalog are configured),
     Sources and Not verified. $notes comes from App\Tuitor\LessonNotes::parse. --}}
@php
    use App\Patterns\Prose;
    use App\Tuitor\LessonNotes;

    $lessons = array_values($course['lessons']);
    $index = (int) array_search($lesson['lesson_id'], array_column($lessons, 'lesson_id'), true);
    $previous = $lessons[$index - 1] ?? null;
    $next = $lessons[$index + 1] ?? null;

    $pack = $lesson['pack'];
    $hasPack = is_array($pack) && is_string($pack['pack_id'] ?? null) && is_int($pack['version'] ?? null);
    $packRef = $hasPack ? $pack['pack_id'].'@'.$pack['version'] : null;
    $goal = is_string($lesson['goal']) ? $lesson['goal'] : '';
    $sources = array_values(array_filter((array) ($lesson['sources'] ?? []), 'is_string'));
@endphp
@extends('tuitor.layout')

@section('title', $lesson['title'].' — '.$course['title'].' — tuitor')
@section('description', $goal !== '' ? str_replace('`', '', $goal) : $lesson['title'].', a lesson in '.$course['title'].'.')

@section('main')
    <section class="wr-hero">
        <div class="wr-hero__aurora" aria-hidden="true"></div>
        <div class="wr-wrap wr-hero__inner">
            <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>TUITOR — {{ Str::upper($course['title']) }} — LESSON {{ $index + 1 }} OF {{ count($lessons) }}</p>
            <h1 class="wr-display wr-hero__title tt-title">{{ $lesson['title'] }}</h1>
            @if ($goal !== '')
                <p class="wr-hero__lede">{{ Prose::inline($goal) }}</p>
            @endif
            @unless ($course['published'])
                <p class="wr-stamp wr-stamp--inline">Draft, not approved</p>
            @endunless
            <div class="wr-hero__actions">
                <a href="{{ route('tuitor.course', $course['course_id']) }}" class="wr-btn wr-btn--quiet wr-btn--sm">← {{ Str::upper($course['title']) }}</a>
            </div>
        </div>
    </section>

    <section class="wr-wrap tt-section">
        @include('tuitor.partials.draft', ['course' => $course])

        @if ($notes['body'] !== '')
            <article class="tt-prose">{{ LessonNotes::html($notes['body']) }}</article>
        @else
            <p class="tt-note">This lesson's notes are not written yet.</p>
        @endif
    </section>

    @if ($hasPack)
        <section class="wr-wrap tt-section" id="try-it">
            <h2 class="wr-display wr-display--h2">Try it in <span class="wr-em">tuitor.</span></h2>
            @if ($install->ready())
                <div class="tt-prose">
                    <p>Install tuitor and set its catalog first: see <a href="{{ route('tuitor.learn') }}#install">Learn with tuitor</a>. This lesson's pack is <code>{{ $packRef }}</code>.</p>
                    @if (is_string($notes['try']) && $notes['try'] !== '')
                        {{ LessonNotes::html($notes['try']) }}
                    @else
                        <pre><code>mkdir {{ $pack['pack_id'] }} &amp;&amp; cd {{ $pack['pack_id'] }}
tuitor start {{ $packRef }}
tuitor next</code></pre>
                    @endif
                </div>
            @else
                @include('tuitor.partials.coming')
                <div class="tt-prose">
                    <p>This lesson's pack is <code>{{ $packRef }}</code>.</p>
                </div>
            @endif
        </section>
    @endif

    <section class="wr-wrap tt-section">
        @if (is_string($notes['sources']) && $notes['sources'] !== '')
            <h2 class="wr-display wr-display--h2">The <span class="wr-em">sources.</span></h2>
            <div class="tt-prose">{{ LessonNotes::html($notes['sources']) }}</div>
        @elseif ($sources)
            <h2 class="wr-display wr-display--h2">The <span class="wr-em">sources.</span></h2>
            <div class="tt-prose">
                <ul>
                    @foreach ($sources as $source)
                        <li>{{ Prose::inline($source) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (is_string($notes['unverified']) && $notes['unverified'] !== '')
            <h2 class="wr-display wr-display--h2">Not <span class="wr-em">verified.</span></h2>
            <div class="tt-prose">{{ LessonNotes::html($notes['unverified']) }}</div>
        @endif

        <nav class="tt-pager" aria-label="Lessons">
            @if ($previous)
                <a href="{{ route('tuitor.lesson', [$course['course_id'], $previous['lesson_id']]) }}" class="wr-btn wr-btn--quiet wr-btn--sm">← {{ $previous['title'] }}</a>
            @else
                <span></span>
            @endif
            @if ($next)
                <a href="{{ route('tuitor.lesson', [$course['course_id'], $next['lesson_id']]) }}" class="wr-btn wr-btn--quiet wr-btn--sm">{{ $next['title'] }} →</a>
            @endif
        </nav>
    </section>
@endsection
