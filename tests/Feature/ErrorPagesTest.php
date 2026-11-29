<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

function assertBrandedErrorPage(string $html, int $code): void
{
    expect($html)
        ->toContain('class="wr-wordmark"')
        ->toContain('<a href="/" class="wr-wordmark"')
        ->toContain('class="wr-rainbow"')
        ->toContain('ERROR '.$code)
        ->toContain('back to mary.win')
        ->toContain('/favicon.svg')
        ->toContain('fonts.googleapis.com')
        ->not->toContain('Laravel');

    expect(substr_count($html, '<main'))->toBe(1);
    expect(substr_count($html, '</main>'))->toBe(1);
    expect(substr_count($html, 'data-theme-toggle>'))->toBe(1);
}

test('an unknown url returns the branded 404 page with one main', function () {
    $response = $this->get('/this-page-was-never-entered');

    $response->assertNotFound();
    assertBrandedErrorPage($response->getContent(), 404);
    expect($response->getContent())->toContain('<title>404 — not found — mary.win</title>');
});

test('the 404 page does not start a session', function () {
    $this->get('/this-page-was-never-entered')
        ->assertNotFound()
        ->assertCookieMissing(config('session.cookie'));
});

test('aborts render the matching branded page', function (int $code) {
    Route::get('/_test/abort/{code}', fn (int $code) => abort($code));

    $response = $this->get("/_test/abort/{$code}");

    $response->assertStatus($code);
    assertBrandedErrorPage($response->getContent(), $code);
})->with([403, 419, 429, 500, 503]);

test('an unhandled exception renders the branded 500 page when debug is off', function () {
    config(['app.debug' => false]);
    Route::get('/_test/boom', fn () => throw new RuntimeException('boom'));

    $response = $this->get('/_test/boom');

    $response->assertStatus(500);
    assertBrandedErrorPage($response->getContent(), 500);
    expect($response->getContent())->not->toContain('boom');
});

test('error views render without the database, session or an authenticated user', function (int $code) {
    $queries = 0;
    DB::listen(function () use (&$queries) {
        $queries++;
    });

    // Point the default connection at a database that cannot exist: any query would throw.
    config([
        'database.connections.broken' => ['driver' => 'pgsql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'none'],
        'database.default' => 'broken',
        'session.driver' => 'database',
    ]);

    $html = view("errors.{$code}")->render();

    expect($queries)->toBe(0);
    assertBrandedErrorPage($html, $code);
})->with([404, 403, 419, 429, 500, 503]);
