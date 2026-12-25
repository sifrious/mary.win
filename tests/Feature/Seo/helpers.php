<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;

/** @return list<string> */
function sitemapLocs(string $xml): array
{
    $document = new DOMDocument;
    expect($document->loadXML($xml))->toBeTrue();

    $locs = [];
    foreach ($document->getElementsByTagNameNS('http://www.sitemaps.org/schemas/sitemap/0.9', 'loc') as $loc) {
        $locs[] = $loc->textContent;
    }

    return $locs;
}

function headXPath(string $html): DOMXPath
{
    $document = new DOMDocument;
    @$document->loadHTML('<?xml encoding="UTF-8">'.$html);

    return new DOMXPath($document);
}

function isNoindex(TestResponse $response): bool
{
    return str_contains((string) $response->headers->get('X-Robots-Tag'), 'noindex')
        || headXPath($response->getContent())->query('//meta[@name="robots"][contains(@content, "noindex")]')->length > 0;
}

function isHtmlPage(TestResponse $response): bool
{
    return $response->getStatusCode() === 200
        && str_starts_with((string) $response->headers->get('Content-Type'), 'text/html');
}

/** Every parameterless GET route, as a path. @return list<string> */
function parameterlessPaths(): array
{
    $paths = [];
    foreach (Route::getRoutes()->getRoutes() as $route) {
        if (in_array('GET', $route->methods(), true) && $route->parameterNames() === []) {
            $paths[] = '/'.ltrim($route->uri(), '/');
        }
    }

    return array_values(array_unique($paths));
}
