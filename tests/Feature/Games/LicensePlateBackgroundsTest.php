<?php

declare(strict_types=1);

it('serves each state background as an SVG', function () {
    $this->withoutVite();

    foreach (['pa', 'CA', 'dc', 'generic'] as $code) {
        $response = $this->get('/games/license-plates/plates/'.$code.'.svg');

        $response->assertOk();
        expect($response->headers->get('Content-Type'))->toStartWith('image/svg+xml')
            ->and(file_get_contents($response->getFile()->getPathname()))
            ->toContain('viewBox="0 0 1200 600"');
    }
});

it('refuses an unknown plate background', function () {
    $this->withoutVite();

    $this->get('/games/license-plates/plates/xx.svg')->assertNotFound();
});

it('renders the downloadable backgrounds page', function () {
    $this->withoutVite();

    $this->get('/games/license-plates/backgrounds')
        ->assertOk()
        ->assertSee('plate backgrounds')
        ->assertSee('download all')
        ->assertSee('pennsylvania')
        ->assertSee('district of columbia')
        ->assertSee(route('games.license-plates.backgrounds.zip', [], false), false);
});

it('offers a zip of all fifty-one backgrounds plus the generic fallback', function () {
    $response = $this->get('/games/license-plates/backgrounds/state-plates.zip');

    $response->assertOk()->assertDownload('state-plates.zip');

    $tmp = tempnam(sys_get_temp_dir(), 'plates-test-');
    file_put_contents($tmp, file_get_contents($response->getFile()->getPathname()));

    $zip = new ZipArchive;
    expect($zip->open($tmp))->toBeTrue()
        ->and($zip->numFiles)->toBe(52)
        ->and($zip->locateName('pa.svg'))->not->toBeFalse()
        ->and($zip->locateName('dc.svg'))->not->toBeFalse()
        ->and($zip->locateName('generic.svg'))->not->toBeFalse();

    $zip->close();
    @unlink($tmp);
});

it('links the backgrounds page from the game', function () {
    $this->withoutVite();

    $this->get('/games/license-plates')
        ->assertOk()
        ->assertSee('plate backgrounds')
        ->assertSee(route('games.license-plates.backgrounds', [], false), false);
});

it('lists D.C. in the state picker', function () {
    $this->withoutVite();

    $this->get('/games/license-plates')
        ->assertOk()
        ->assertSee('district of columbia', false)
        ->assertSee('value="DC"', false);
});

it('sizes the game plate at a 2-by-1 ratio without stretching the art', function () {
    $this->withoutVite();

    $html = $this->get('/games/license-plates')->assertOk()->getContent();

    expect($html)->toContain('aspect-ratio: 2 / 1')
        ->and($html)->toContain('background-size: cover')
        ->and($html)->not->toContain('background-size: 100% 100%')
        ->and($html)->not->toContain('lpg__cell--num { opacity');
});

it('sizes gallery cards at a 2-by-1 ratio so images are not letterboxed', function () {
    $this->withoutVite();

    $html = $this->get('/games/license-plates/backgrounds')->assertOk()->getContent();

    expect($html)->toContain('card__art')
        ->and($html)->toContain('height: auto')
        ->and($html)->toContain('aspect-ratio: 2 / 1')
        ->and($html)->toContain('width="1200"')
        ->and($html)->toContain('height="600"');
});
