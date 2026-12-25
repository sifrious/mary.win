<?php

use App\Patterns\PatternLibrary;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/helpers.php';

uses(RefreshDatabase::class);

beforeEach(fn () => config(['app.url' => 'https://mary.win']));

test('a page that had no search tags now has one full set', function (string $path) {
    // Another host, to show the canonical comes from config and not from the request.
    $head = headXPath($this->get('http://other.test'.$path)->assertOk()->getContent());

    $one = function (string $query) use ($head): string {
        $nodes = $head->query($query);
        expect($nodes)->toHaveCount(1, $query);

        return trim($nodes->item(0)->nodeValue);
    };

    $description = $one('//meta[@name="description"]/@content');

    expect(mb_strlen($description))->toBeGreaterThanOrEqual(50)->toBeLessThanOrEqual(160)
        ->and($one('//link[@rel="canonical"]/@href'))->toBe('https://mary.win'.$path)
        ->and($one('//meta[@property="og:url"]/@content'))->toBe('https://mary.win'.$path)
        ->and($one('//meta[@property="og:title"]/@content'))->not->toBe('')
        ->and($one('//meta[@property="og:description"]/@content'))->toBe($description)
        ->and($one('//meta[@property="og:type"]/@content'))->toBe('website')
        ->and($one('//meta[@name="twitter:card"]/@content'))->toBe('summary')
        ->and($head->query('//meta[@property="og:image"]'))->toHaveCount(0);
})->with([
    '/',
    '/omt',
    '/kite',
    '/games/four-letter-words',
    '/games/four-letter-words/play',
    '/games/license-plates',
    '/games/license-plates/backgrounds',
]);

test('no page has two canonicals, descriptions or og titles', function () {
    $paths = [
        ...parameterlessPaths(),
        ...array_map(fn (string $slug) => "/patterns/$slug", array_keys(app(PatternLibrary::class)->all())),
    ];

    foreach ($paths as $path) {
        $response = $this->get($path);

        if (! isHtmlPage($response)) {
            continue;
        }

        $head = headXPath($response->getContent());

        foreach (['//link[@rel="canonical"]', '//meta[@name="description"]', '//meta[@property="og:title"]'] as $query) {
            expect($head->query($query)->length)->toBeLessThanOrEqual(1, "$path repeats $query");
        }
    }
});
