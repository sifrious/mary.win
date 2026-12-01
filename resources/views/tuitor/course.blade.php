{{-- One course from the snapshot: its lessons in order, and what it needs. --}}
@php
    use App\Patterns\Prose;

    $summary = (string) ($course['summary'] ?? '');
    $audience = (string) ($course['audience'] ?? '');
@endphp
@extends('tuitor.layout')

@section('title', $course['title'].' — tuitor')
@section('description', $summary !== '' ? str_replace('`', '', $summary) : $course['title'].', a tuitor course.')

@section('main')
    <section class="wr-hero">
        <div class="wr-hero__aurora" aria-hidden="true"></div>
        <div class="wr-wrap wr-hero__inner">
            <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>TUITOR — COURSE</p>
            <h1 class="wr-display wr-hero__title tt-title">{{ $course['title'] }}</h1>
            @if ($summary !== '')
                <p class="wr-hero__lede">{{ Prose::inline($summary) }}</p>
            @endif
            @if ($audience !== '')
                <p class="wr-meta" style="margin-top: 14px;">For: {{ Prose::inline($audience) }}</p>
            @endif
            @unless ($course['published'])
                <p class="wr-stamp wr-stamp--inline">Draft, not approved</p>
            @endunless
            <div class="wr-hero__actions">
                <a href="{{ route('tuitor.learn') }}" class="wr-btn wr-btn--quiet wr-btn--sm">← LEARN WITH TUITOR</a>
            </div>
        </div>
    </section>

    <section class="wr-wrap tt-section">
        @include('tuitor.partials.draft', ['course' => $course])

        <h2 class="wr-display wr-display--h2">Before you <span class="wr-em">start.</span></h2>
        <div class="tt-prose">
            @if ($install->ready())
                <p>Install tuitor and set its catalog first: see <a href="{{ route('tuitor.learn') }}#install">Learn with tuitor</a>.</p>
            @else
                @include('tuitor.partials.coming')
            @endif
            @if ($course['tools'])
                <p>This course needs:</p>
                <ul>
                    @foreach ($course['tools'] as $tool)
                        @php
                            $min = is_string($tool['min_version'] ?? null) ? ' '.$tool['min_version'].' or later' : '';
                            $how = is_string($tool['install'] ?? null) ? ' '.$tool['install'] : '';
                        @endphp
                        <li><code>{{ $tool['name'] ?? '' }}</code>{{ $min }}.{{ $how }}</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    <section class="wr-wrap tt-section">
        <h2 class="wr-display wr-display--h2">The <span class="wr-em">lessons.</span></h2>
        <div class="wr-plate">
            <div class="wr-plate__head">
                <span class="wr-label">IN ORDER — {{ trans_choice(':count LESSON|:count LESSONS', count($course['lessons'])) }}</span>
                <span class="wr-plate__bar" aria-hidden="true"></span>
            </div>
            <ol class="wr-plate__body tt-lesson" style="list-style: none; margin: 0;">
                @foreach ($course['lessons'] as $lesson)
                    <li>
                        <div class="wr-row">
                            <span class="tt-n">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <a href="{{ route('tuitor.lesson', [$course['course_id'], $lesson['lesson_id']]) }}" class="wr-row__name">{{ $lesson['title'] }}</a>
                            <span class="wr-leader" aria-hidden="true"></span>
                            <span class="wr-row__status">{{ is_array($lesson['pack']) ? 'pack '.$lesson['pack']['pack_id'].'@'.$lesson['pack']['version'] : 'notes only' }}</span>
                        </div>
                        @if (is_string($lesson['goal']) && $lesson['goal'] !== '')
                            <span class="tt-goal">{{ Prose::inline($lesson['goal']) }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endsection
