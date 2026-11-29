<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('titles the landing page once, without a doubled suffix', function () {
    $html = $this->get(route('kite.index'))->assertOk()->getContent();

    expect($html)->toContain('<title>Kite Reader</title>')
        ->not->toContain('Kite Reader — Kite Reader');
});

it('keeps the page name and suffix on other kite pages', function () {
    $user = User::factory()->withGithub()->create();

    $this->actingAs($user)->get(route('kite.terms.index'))
        ->assertOk()
        ->assertSee('<title>Terms — Kite Reader</title>', false);
});
