<?php

use Illuminate\Support\Facades\DB;

test('sitemap.xml lists the public pages with absolute urls', function () {
    config(['app.url' => 'https://mary.win']);

    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    $response = $this->get('/sitemap.xml');

    $response->assertOk();
    expect($response->headers->get('Content-Type'))->toStartWith('application/xml');
    expect($queries)->toBe(0);

    $xml = simplexml_load_string($response->getContent());
    expect($xml)->not->toBeFalse();
    expect($xml->getName())->toBe('urlset');

    $locs = [];
    foreach ($xml->url as $url) {
        $locs[] = (string) $url->loc;
    }

    expect($locs)->toBe([
        'https://mary.win/',
        'https://mary.win/talks/nativephp-patterns',
        'https://mary.win/talks/loved',
        'https://mary.win/games/four-letter-words',
        'https://mary.win/games/license-plates',
        'https://mary.win/games/license-plates/backgrounds',
        'https://mary.win/kite',
    ]);
});

test('sitemap.xml does not start a session', function () {
    $this->get('/sitemap.xml')
        ->assertOk()
        ->assertCookieMissing(config('session.cookie'));
});

test('robots.txt points at the sitemap', function () {
    expect(file_get_contents(public_path('robots.txt')))
        ->toContain('Sitemap: https://mary.win/sitemap.xml');
});
