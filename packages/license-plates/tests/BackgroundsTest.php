<?php

declare(strict_types=1);

use LicensePlates\Art\Backgrounds;

/** @return list<string> */
function lpBackgroundFiles(): array
{
    $dir = Backgrounds::directory();
    $files = glob($dir.'/*.svg');

    expect($files)->toBeArray();

    return array_values($files);
}

test('the catalog lists fifty states plus DC with unique codes', function () {
    $catalog = Backgrounds::catalog();
    $codes = array_keys($catalog);

    expect(count($codes))->toBe(51)
        ->and(count(array_unique($codes)))->toBe(51)
        ->and($catalog)->toHaveKey('PA')
        ->and($catalog)->toHaveKey('DC')
        ->and($catalog)->not->toHaveKey('generic');
});

test('every catalog entry has a matching SVG with a 12-by-6 viewBox', function () {
    foreach (Backgrounds::catalog() as $code => $entry) {
        $path = Backgrounds::pathFor($code);

        expect($path)->toBeFile()
            ->and(basename($path))->toBe(strtolower($code).'.svg')
            ->and($entry['ink'])->toBeIn(['dark', 'light'])
            ->and($entry['field'])->toMatch('/^#[0-9a-fA-F]{6}$/')
            ->and($entry['name'])->not->toBeEmpty();

        $xml = file_get_contents($path);
        expect($xml)->not->toBeFalse();

        $document = new DOMDocument;
        expect($document->loadXML($xml))->toBeTrue();

        $svg = $document->documentElement;
        expect($svg)->not->toBeNull()
            ->and($svg->tagName)->toBe('svg')
            ->and($svg->getAttribute('viewBox'))->toBe('0 0 1200 600');

        expect($xml)
            ->not->toContain('<image')
            ->not->toContain('xlink:href')
            ->not->toContain('@font-face')
            ->not->toContain('http://fonts')
            ->not->toContain('https://fonts');
    }
});

test('the generic fallback is a valid empty plate', function () {
    $path = Backgrounds::pathFor('no-such-state');

    expect(basename($path))->toBe('generic.svg');

    $document = new DOMDocument;
    expect($document->loadXML(file_get_contents($path)))->toBeTrue()
        ->and($document->documentElement->getAttribute('viewBox'))->toBe('0 0 1200 600');
});

test('known codes resolve and unknown codes do not', function () {
    expect(Backgrounds::resolve('pa')['filename'])->toBe('pa.svg')
        ->and(Backgrounds::resolve('DC')['filename'])->toBe('dc.svg')
        ->and(Backgrounds::resolve('generic')['filename'])->toBe('generic.svg')
        ->and(Backgrounds::resolve('XX'))->toBeNull();
});

test('California and Nevada use light letters on a dark field', function () {
    expect(Backgrounds::ink('CA'))->toBe('light')
        ->and(Backgrounds::ink('NV'))->toBe('light')
        ->and(Backgrounds::ink('PA'))->toBe('dark')
        ->and(Backgrounds::field('PA'))->toBe('#f0c14d');
});

test('url paths point at the public plate route', function () {
    expect(Backgrounds::urlPath('PA'))->toBe('/games/license-plates/plates/pa.svg')
        ->and(Backgrounds::urlPath('unknown'))->toBe('/games/license-plates/plates/generic.svg');
});
