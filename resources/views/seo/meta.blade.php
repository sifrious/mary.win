{{--
    Search and link-preview tags for one page. Include once, inside <head>, on a page
    that has no description, canonical or og: tags of its own.
    route: the page's route name. title, description: plain text.
    Canonical: https://developers.google.com/search/docs/crawling-indexing/consolidate-duplicate-urls
    Open Graph: https://ogp.me/ (og:image is left out: these pages have no share image)
--}}
@php($canonical = \App\Seo\PageMeta::canonical($route))
<meta name="description" content="{{ $description }}" />
<link rel="canonical" href="{{ $canonical }}" />
<meta property="og:type" content="website" />
<meta property="og:site_name" content="mary.win" />
<meta property="og:title" content="{{ $title }}" />
<meta property="og:description" content="{{ $description }}" />
<meta property="og:url" content="{{ $canonical }}" />
<meta name="twitter:card" content="summary" />
