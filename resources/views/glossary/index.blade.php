<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

@include('glossary._head', [
    'title' => 'Glossary',
    'description' => 'One definition per term across the courses and talks, each tagged by language and cited to its source.',
])

<body>
    <div class="wr">
        @include('glossary._header')

        <main id="main">
            <section class="wr-hero">
                <div class="wr-hero__aurora" aria-hidden="true"></div>
                <div class="wr-wrap wr-hero__inner">
                    <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>REFERENCE — GLOSSARY</p>
                    <h1 class="wr-display wr-hero__title gl-title">Glossary</h1>
                    <p class="wr-hero__lede">The terms the courses and talks use, defined once. Each definition is tagged with the language it is about and cited in the <a href="{{ route('bibliography') }}">bibliography</a>.</p>
                </div>
            </section>

            <section class="wr-wrap" style="padding-bottom: 80px;">
                <div class="gl">
                @if ($total === 0)
                    <p class="gl-body">No terms have been loaded yet.</p>
                @else
                    <ul class="gl-filters" aria-label="Filter by language">
                        <li><a href="{{ route('glossary') }}" class="wr-btn wr-btn--quiet wr-btn--sm" @if ($tag === null) aria-current="true" @endif>All · {{ $total }}</a></li>
                        @foreach ($tagCounts as $name => $count)
                            <li><a href="{{ route('glossary', ['tag' => $name]) }}" class="wr-btn wr-btn--quiet wr-btn--sm" @if ($tag === $name) aria-current="true" @endif>{{ $name }} · {{ $count }}</a></li>
                        @endforeach
                    </ul>

                    <ul class="gl-letters" aria-label="Jump to a letter">
                        @foreach ($concepts->groupBy(fn ($concept) => strtoupper(substr($concept->term, 0, 1))) as $letter => $group)
                            <li><a href="#{{ $group->first()->slug }}">{{ $letter }}</a></li>
                        @endforeach
                    </ul>

                    @foreach ($concepts as $concept)
                        @php
                            $statements = $concept->statements();
                            $definitions = $statements->where('role', $definitionRole);
                            $parts = $statements->where('role', '!=', $definitionRole);
                            $sources = $statements->flatMap(fn ($statement) => $statement->citations)
                                ->map(fn ($citation) => $citation->source)
                                ->filter()
                                ->unique('id');
                        @endphp
                        <section class="gl-term" id="{{ $concept->slug }}">
                            <h2 class="wr-display">{{ $concept->term }}@foreach ($concept->tags() as $name)<span class="gl-tag">{{ $name }}</span>@endforeach</h2>
                            @if ($concept->summary)
                                <p class="gl-summary">{{ $concept->summary }}</p>
                            @endif
                            @foreach ($definitions as $statement)
                                <p class="gl-body">{{ $statement->html() }}</p>
                            @endforeach
                            @if ($parts->isNotEmpty())
                                <dl>
                                    @foreach ($parts as $statement)
                                        <dt>{{ $statement->role }}</dt>
                                        <dd>{{ $statement->html() }}@foreach ($statement->tags ?? [] as $name)<span class="gl-tag">{{ $name }}</span>@endforeach</dd>
                                    @endforeach
                                </dl>
                            @endif
                            @if ($sources->isNotEmpty())
                                <p class="gl-meta">Sources:
                                    @foreach ($sources as $source)
                                        <a href="{{ route('bibliography') }}#source-{{ $source->id }}">{{ $source->title }}</a>@if (! $loop->last); @endif
                                    @endforeach
                                </p>
                            @endif
                            @if ($concept->related->isNotEmpty())
                                <p class="gl-meta">See also:
                                    @foreach ($concept->related as $other)
                                        <a href="{{ route('glossary') }}#{{ $other->slug }}">{{ $other->term }}</a>@if (! $loop->last), @endif
                                    @endforeach
                                </p>
                            @endif
                        </section>
                    @endforeach
                @endif
                </div>
            </section>
        </main>

        @include('glossary._footer')
    </div>
</body>

</html>
