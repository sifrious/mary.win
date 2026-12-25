<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

// The home page and the loved-talks index read the database.
uses(RefreshDatabase::class);

test('the queued go pages render and keep the page promises', function (string $uri, string $text) {
    $html = $this->get($uri)->assertOk()->assertSee($text)->getContent();

    expect(substr_count($html, '<main'))->toBe(1)
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and($html)->toContain('<meta name="robots" content="noindex, nofollow" />')
        ->and($html)->toContain('<span class="wr-em">sources.</span>')
        ->and($html)->not->toContain('csrf-token');
})->with([
    'project' => ['/projects/slide-events-go', 'that knows when to stop'],
    'article' => ['/articles/go-bounded-crawl-api', 'A bounded crawl API'],
]);

test('the queued go pages are unlisted', function () {
    foreach (['/', '/rusty', '/talks/loved', '/talks/nativephp-patterns', '/sitemap.xml'] as $public) {
        expect($this->get($public)->assertOk()->getContent())
            ->not->toContain('slide-events-go')
            ->not->toContain('go-bounded-crawl-api');
    }
});
