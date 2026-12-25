<?php

use Illuminate\Support\Facades\Route;

test('the privacy link in the consent copy resolves to a page', function () {
    $html = $this->get('/')->assertOk()->getContent();

    preg_match('/<label for="mailing-list-consent">.*?<a href="([^"]+)">Privacy notice<\/a>/s', $html, $link);

    expect($link[1] ?? null)->toBe(config('mailing-list.privacy_url'));

    $this->get($link[1])->assertOk()->assertSee('Privacy notice');
});

test('the default privacy url is the named privacy route', function () {
    expect(Route::has('privacy'))->toBeTrue()
        ->and(route('privacy', absolute: false))->toBe('/privacy')
        ->and(config('mailing-list.privacy_url'))->toBe('/privacy');
});

test('the privacy notice names each thing the signup stores and links back to the form', function () {
    $this->get(route('privacy'))
        ->assertOk()
        ->assertSee('The email address entered in the form.')
        ->assertSee('The consent sentence shown beside the checkbox')
        ->assertSee('The IP address the form was submitted from.')
        ->assertSee('unsubscribe link')
        ->assertSee(route('home').'#mailing-list', false);
});

test('the privacy notice claims local-only storage only while the null syncer is configured', function () {
    config(['mailing-list.syncer' => 'null']);
    $this->get(route('privacy'))->assertSee('not copied to an outside mailing-list provider');

    config(['mailing-list.syncer' => 'some-provider']);
    $this->get(route('privacy'))->assertDontSee('not copied to an outside mailing-list provider');
});
