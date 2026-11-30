<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="light">

@include('glossary._head', [
    'title' => 'Bibliography',
    'description' => 'The sources the glossary cites, with the terms that rest on each one.',
])

<body>
    <div class="wr">
        @include('glossary._header')

        <main id="main">
            <section class="wr-hero">
                <div class="wr-hero__aurora" aria-hidden="true"></div>
                <div class="wr-wrap wr-hero__inner">
                    <p class="wr-entry"><span class="wr-dot" aria-hidden="true"></span>REFERENCE — BIBLIOGRAPHY</p>
                    <h1 class="wr-display wr-hero__title gl-title">Bibliography</h1>
                    <p class="wr-hero__lede">Every source a <a href="{{ route('glossary') }}">glossary</a> definition cites, with the terms that rest on it.</p>
                </div>
            </section>

            <section class="wr-wrap" style="padding-bottom: 80px;">
                <div class="gl">
                @if ($sources->isEmpty())
                    <p class="gl-body">No sources have been loaded yet.</p>
                @else
                    <ul class="gl-list">
                        @foreach ($sources as $source)
                            @php
                                $terms = $source->citations
                                    ->map(fn ($citation) => $citation->citable?->cluster?->concepts->first())
                                    ->filter()
                                    ->unique('id')
                                    ->sortBy(fn ($concept) => strtolower($concept->term));
                            @endphp
                            <li id="source-{{ $source->id }}">
                                @if ($source->url)
                                    <a href="{{ $source->url }}" rel="noopener">{{ $source->title }}</a>
                                @else
                                    {{ $source->title }}
                                @endif
                                @if ($terms->isNotEmpty())
                                    <span class="gl-meta" style="display: block;">Cited by:
                                        @foreach ($terms as $concept)
                                            <a href="{{ route('glossary') }}#{{ $concept->slug }}">{{ $concept->term }}</a>@if (! $loop->last), @endif
                                        @endforeach
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
                </div>
            </section>
        </main>

        @include('glossary._footer')
    </div>
</body>

</html>
