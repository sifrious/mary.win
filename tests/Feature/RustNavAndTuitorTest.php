<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

// The home page reads the database; without it it renders an error page.
uses(RefreshDatabase::class);

test('the primary nav links to the Rust pages', function (string $uri) {
    $this->get($uri)->assertOk()
        ->assertSee('<a href="'.route('rusty').'">RUST</a>', false);
})->with([
    '/',
    '/talks/nativephp-patterns',
    '/patterns',
    '/rusty',
    '/rusty/inertia',
    '/rusty/design-patterns',
    '/rusty/beginner',
    '/rusty/laravel-to-rust/01-why-rust-feels-hard-to-php-developers',
]);

test('the Rust hub advertises tuitor as alpha without an install command', function () {
    $this->get('/rusty')->assertOk()
        ->assertSee('TUITOR (ALPHA)')
        ->assertSee('tutorials 1 to 3')
        ->assertDontSee('tuitor start')
        ->assertDontSee('tuitor.dev');
});

test('a tutorial with a pack names it, and one without has no tuitor section', function () {
    $this->get('/rusty/laravel-to-rust/01-why-rust-feels-hard-to-php-developers')->assertOk()
        ->assertSee('Practise it with tuitor (alpha)')
        ->assertSee('<code>laravel-to-rust-01</code>', false)
        ->assertDontSee('tuitor start');

    $this->get('/rusty/laravel-to-rust/04-the-borrow-checker-as-design-feedback')->assertOk()
        ->assertDontSee('data-tuitor=', false);
});

test('the Rust pages do not mention videos or episodes', function (string $uri) {
    $text = strip_tags($this->get($uri)->assertOk()->getContent());

    expect($text)->not->toMatch('/\b(videos?|episodes?)\b/i');
})->with([
    '/rusty',
    '/rusty/design-patterns',
    '/rusty/design-patterns/11-adapters',
    '/rusty/beginner',
    '/rusty/beginner/b05-structs-and-methods',
    '/rusty/laravel-to-rust/03-borrowing-passing-values-without-losing-them',
]);
