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

    expect($response->getContent())->not->toContain('<lastmod>')
        ->not->toContain('<priority>')
        ->not->toContain('<changefreq>');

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
        'https://mary.win/rusty',
        'https://mary.win/rusty/laravel-to-rust/01-why-rust-feels-hard-to-php-developers',
        'https://mary.win/rusty/laravel-to-rust/02-ownership-without-jargon',
        'https://mary.win/rusty/laravel-to-rust/03-borrowing-passing-values-without-losing-them',
        'https://mary.win/rusty/laravel-to-rust/04-the-borrow-checker-as-design-feedback',
        'https://mary.win/rusty/laravel-to-rust/05-lifetimes-without-mysticism',
        'https://mary.win/rusty/laravel-to-rust/06-option-instead-of-null',
        'https://mary.win/rusty/laravel-to-rust/07-result-instead-of-exceptions',
        'https://mary.win/rusty/laravel-to-rust/08-traits-versus-php-interfaces',
        'https://mary.win/rusty/laravel-to-rust/09-dependency-assembly-versus-service-container-resolution',
        'https://mary.win/rusty/laravel-to-rust/10-collections-and-iterators',
        'https://mary.win/rusty/laravel-to-rust/11-laravel-jobs-versus-async-rust',
        'https://mary.win/rusty/laravel-to-rust/12-shared-mutable-state-arc-mutex-and-channels',
        'https://mary.win/rusty/laravel-to-rust/13-eloquent-brain-versus-rust-data-modeling',
        'https://mary.win/rusty/laravel-to-rust/14-artisan-versus-cargo-and-custom-commands',
        'https://mary.win/rusty/laravel-to-rust/15-build-a-laravel-style-application-in-rust',
        'https://mary.win/rusty/laravel-to-rust/16-what-laravels-developer-experience-can-teach-rust',
        'https://mary.win/rusty/design-patterns',
        'https://mary.win/rusty/design-patterns/01-composition-root',
        'https://mary.win/rusty/design-patterns/02-builders',
        'https://mary.win/rusty/design-patterns/03-newtypes',
        'https://mary.win/rusty/design-patterns/04-typestate',
        'https://mary.win/rusty/design-patterns/05-commands',
        'https://mary.win/rusty/design-patterns/06-functional-core',
        'https://mary.win/rusty/design-patterns/07-strategy',
        'https://mary.win/rusty/design-patterns/08-enums',
        'https://mary.win/rusty/design-patterns/09-typed-results',
        'https://mary.win/rusty/design-patterns/10-actors',
        'https://mary.win/rusty/design-patterns/11-adapters',
        'https://mary.win/rusty/design-patterns/12-raii',
        'https://mary.win/rusty/beginner',
        'https://mary.win/rusty/beginner/b01-cargo-and-composer',
        'https://mary.win/rusty/beginner/b02-variables-and-types',
        'https://mary.win/rusty/beginner/b03-functions-and-control-flow',
        'https://mary.win/rusty/beginner/b04-vec-and-hashmap',
        'https://mary.win/rusty/beginner/b05-structs-and-methods',
        'https://mary.win/rusty/beginner/b06-enums-and-match',
        'https://mary.win/rusty/beginner/b07-option-and-result',
        'https://mary.win/rusty/beginner/b08-modules-and-crates',
        'https://mary.win/rusty/beginner/b09-reading-compiler-errors',
        'https://mary.win/patterns',
        'https://mary.win/talks/loved',
        'https://mary.win/omt',
        'https://mary.win/games/four-letter-words',
        'https://mary.win/games/license-plates',
        'https://mary.win/games/license-plates/backgrounds',
        'https://mary.win/kite',
        'https://mary.win/games/four-letter-words/play',
        'https://mary.win/patterns/actors',
        'https://mary.win/patterns/adapter',
        'https://mary.win/patterns/bridge',
        'https://mary.win/patterns/builder',
        'https://mary.win/patterns/command',
        'https://mary.win/patterns/composite',
        'https://mary.win/patterns/composition-root',
        'https://mary.win/patterns/cqrs',
        'https://mary.win/patterns/data-mapper',
        'https://mary.win/patterns/enums',
        'https://mary.win/patterns/facade',
        'https://mary.win/patterns/factory',
        'https://mary.win/patterns/front-controller',
        'https://mary.win/patterns/functional-core',
        'https://mary.win/patterns/hexagonal',
        'https://mary.win/patterns/interpreter',
        'https://mary.win/patterns/inversion-of-control',
        'https://mary.win/patterns/iterator',
        'https://mary.win/patterns/newtype',
        'https://mary.win/patterns/observer',
        'https://mary.win/patterns/producer-consumer',
        'https://mary.win/patterns/proxy',
        'https://mary.win/patterns/raii',
        'https://mary.win/patterns/reconciliation',
        'https://mary.win/patterns/repository',
        'https://mary.win/patterns/service-layer',
        'https://mary.win/patterns/singleton',
        'https://mary.win/patterns/strategy',
        'https://mary.win/patterns/structural-sharing',
        'https://mary.win/patterns/typed-results',
        'https://mary.win/patterns/typestate',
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
