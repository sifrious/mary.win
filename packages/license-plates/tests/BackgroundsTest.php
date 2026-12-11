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
            ->and($svg->getAttribute('viewBox'))->toBe('0 0 1200 600')
            ->and($svg->getAttribute('width'))->toBe('1200')
            ->and($svg->getAttribute('height'))->toBe('600');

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
        ->and($document->documentElement->getAttribute('viewBox'))->toBe('0 0 1200 600')
        ->and($document->documentElement->getAttribute('width'))->toBe('1200')
        ->and($document->documentElement->getAttribute('height'))->toBe('600');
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

test('every plate keeps a calm solid letter band at 4.5:1 against its letter ink', function () {
    $bandTop = Backgrounds::LETTER_BAND_TOP;
    $bandBottom = Backgrounds::LETTER_BAND_BOTTOM;
    $bandHeight = $bandBottom - $bandTop;

    foreach (Backgrounds::catalog() as $code => $entry) {
        $xml = file_get_contents(Backgrounds::pathFor($code));
        $document = new DOMDocument;
        expect($document->loadXML($xml))->toBeTrue();

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('svg', 'http://www.w3.org/2000/svg');
        $bands = $xpath->query('//*[@data-letter-band="true"]');
        expect($bands->length)->toBe(1, $code.' is missing a letter-band backing');

        $band = $bands->item(0);
        expect((float) $band->getAttribute('y'))->toBe((float) $bandTop)
            ->and((float) $band->getAttribute('height'))->toBe((float) $bandHeight)
            ->and((float) $band->getAttribute('width'))->toBe(1200.0)
            ->and(strtolower($band->getAttribute('fill')))->toBe(strtolower($entry['field']));

        $ratio = Backgrounds::contrastRatio(Backgrounds::letterInkHex($code), $entry['field']);
        expect($ratio)->toBeGreaterThanOrEqual(4.5, sprintf('%s letter ink on field is %.2f:1', $code, $ratio));
    }
});

test('the generic fallback letter band also meets 4.5:1', function () {
    $xml = file_get_contents(Backgrounds::pathFor('generic'));
    $document = new DOMDocument;
    expect($document->loadXML($xml))->toBeTrue();
    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('svg', 'http://www.w3.org/2000/svg');
    $bands = $xpath->query('//*[@data-letter-band="true"]');
    expect($bands->length)->toBe(1);

    $ratio = Backgrounds::contrastRatio(Backgrounds::LETTER_INK_DARK, '#d9d4c8');
    expect($ratio)->toBeGreaterThanOrEqual(4.5);
});

test('Hawaii\'s rainbow stripes sit clear of the state name at 4.5:1', function () {
    $xml = file_get_contents(Backgrounds::pathFor('HI'));
    $document = new DOMDocument;
    expect($document->loadXML($xml))->toBeTrue();

    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('svg', 'http://www.w3.org/2000/svg');
    $text = $xpath->query('//svg:text | //text')->item(0);
    expect($text)->not->toBeNull();

    $baseline = (float) $text->getAttribute('y');
    $fontSize = (float) $text->getAttribute('font-size');
    $capTop = $baseline - $fontSize * 0.8;

    $stripeBottom = 0.0;
    foreach ($xpath->query('//svg:rect | //rect') as $rect) {
        if ($rect->getAttribute('data-letter-band') === 'true') {
            continue;
        }
        $y = (float) $rect->getAttribute('y');
        $h = (float) $rect->getAttribute('height');
        // The full-plate field is 600 tall; ignore it and the rounded clip.
        if ($h >= 600) {
            continue;
        }
        // Top rainbow stripes are coloured bands near y=0 (taller than a hairline).
        if ($h <= 20 && $y < 80) {
            $stripeBottom = max($stripeBottom, $y + $h);
        }
    }

    expect($stripeBottom)->toBeGreaterThanOrEqual(36, 'Hawaii rainbow should be a visible band, not a hairline')
        ->and($capTop - $stripeBottom)->toBeGreaterThanOrEqual(10, 'Hawaii stripes crowd the name')
        ->and($stripeBottom)->toBeLessThan(Backgrounds::LETTER_BAND_TOP, 'Hawaii rainbow entered the letter band');

    $ratio = Backgrounds::contrastRatio($text->getAttribute('fill'), Backgrounds::field('HI'));
    expect($ratio)->toBeGreaterThanOrEqual(4.5, sprintf('Hawaii name contrast is %.2f:1', $ratio));
});

test('downloaded SVGs use a generic sans-serif font stack', function () {
    foreach (array_merge(array_keys(Backgrounds::catalog()), ['generic']) as $code) {
        $xml = file_get_contents(Backgrounds::pathFor($code));
        if (! str_contains($xml, 'font-family')) {
            continue;
        }
        expect($xml)->toContain('sans-serif')
            ->and($xml)->not->toMatch('/font-family="Arial"/');
    }
});
