<?php

use App\Http\Middleware\SecurityHeaders;

test('responses carry referrer and permissions policies', function (string $uri, int $status) {
    $this->get($uri)
        ->assertStatus($status)
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', SecurityHeaders::PERMISSIONS_POLICY);
})->with([
    'sitemap' => ['/sitemap.xml', 200],
    'kite landing' => ['/kite', 200],
    'unknown url' => ['/this-page-was-never-entered', 404],
]);

test('the permissions policy denies camera, microphone and geolocation', function () {
    expect(SecurityHeaders::PERMISSIONS_POLICY)
        ->toContain('camera=()')
        ->toContain('microphone=()')
        ->toContain('geolocation=()');
});

test('no content security policy is sent yet', function () {
    $this->get('/sitemap.xml')->assertHeaderMissing('Content-Security-Policy');
});

test('hsts is sent on secure requests in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('https://localhost/sitemap.xml')
        ->assertOk()
        ->assertHeader('Strict-Transport-Security', 'max-age=31536000');
});

test('hsts is not sent over plain http in production', function () {
    app()->detectEnvironment(fn () => 'production');

    $this->get('http://localhost/sitemap.xml')
        ->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('hsts is not sent outside production, even over https', function () {
    $this->get('https://localhost/sitemap.xml')
        ->assertOk()
        ->assertHeaderMissing('Strict-Transport-Security');
});
