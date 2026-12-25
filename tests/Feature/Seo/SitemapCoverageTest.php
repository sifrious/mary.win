<?php

use App\Patterns\PatternLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/helpers.php';

// The home page and the loved-talks index read the database.
uses(RefreshDatabase::class);

beforeEach(fn () => config(['app.url' => 'https://mary.win']));

/**
 * Pages that answer a signed-out visitor with 200 HTML and no noindex, but are not
 * content: the sign-in forms and the framework's health check. Spelled out here, not
 * derived, so a new one has to be added on purpose.
 */
const NOT_CONTENT = ['login', 'register', 'forgot-password', 'up'];

test('every public indexable page is in the sitemap', function () {
    $locs = sitemapLocs($this->get('/sitemap.xml')->assertOk()->getContent());
    $missing = [];
    $crawled = 0;

    foreach (parameterlessPaths() as $path) {
        $response = $this->get($path);

        if (! isHtmlPage($response) || isNoindex($response) || in_array(ltrim($path, '/'), NOT_CONTENT, true)) {
            continue;
        }

        $crawled++;

        if (! in_array('https://mary.win'.$path, $locs, true)) {
            $missing[] = $path;
        }
    }

    expect($missing)->toBe([])->and($crawled)->toBeGreaterThan(40);
});

test('every sitemap url is a 200 html page that may be indexed', function () {
    $locs = sitemapLocs($this->get('/sitemap.xml')->getContent());

    expect($locs)->not->toBeEmpty()->and(array_unique($locs))->toHaveCount(count($locs));

    foreach ($locs as $loc) {
        $response = $this->get(substr($loc, strlen('https://mary.win')) ?: '/');

        expect(isHtmlPage($response))->toBeTrue("$loc is not a 200 HTML page")
            ->and(isNoindex($response))->toBeFalse("$loc is noindex");
    }
});

test('every pattern page is listed and no inertia draft is', function () {
    $locs = sitemapLocs($this->get('/sitemap.xml')->getContent());
    $slugs = array_keys(app(PatternLibrary::class)->all());

    expect($slugs)->not->toBeEmpty();

    foreach ($slugs as $slug) {
        expect($locs)->toContain("https://mary.win/patterns/$slug");
    }

    $drafts = array_filter(parameterlessPaths(), fn (string $path) => str_starts_with($path, '/rusty/inertia'));

    expect($drafts)->toHaveCount(13)
        ->and(array_filter($locs, fn (string $loc) => str_contains($loc, '/rusty/inertia')))->toBe([]);
});

test('sitemap urls are absolute and escaped', function () {
    config(['app.url' => 'https://mary.win/?a=1&b=2']);

    $xml = $this->get('/sitemap.xml')->getContent();

    expect($xml)->toContain('?a=1&amp;b=2')->not->toContain('&b=2');

    foreach (sitemapLocs($xml) as $loc) {
        expect($loc)->toStartWith('https://mary.win/')->and(strlen($loc))->toBeLessThan(2048);
    }
});
