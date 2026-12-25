<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

/*
 * MME-1338 asks that keyboard, focus, label, error-summary, contrast,
 * reduced-motion and forced-colors behavior follow docs/STYLE.md. That file is
 * not in the repository, so these tests hold the signup component to WCAG 2.2
 * AA directly. They read rendered markup and CSS source; they do not drive a
 * browser.
 */

function signupComponentSource(): string
{
    return file_get_contents(resource_path('views/components/mailing-list-signup.blade.php'));
}

/** WCAG 2.x relative luminance of a #rrggbb color. */
function relativeLuminance(string $hex): float
{
    $channels = array_map(function (string $pair): float {
        $value = hexdec($pair) / 255;

        return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
    }, str_split(ltrim($hex, '#'), 2));

    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function contrastRatio(string $a, string $b): float
{
    $light = max(relativeLuminance($a), relativeLuminance($b));
    $dark = min(relativeLuminance($a), relativeLuminance($b));

    return ($light + 0.05) / ($dark + 0.05);
}

/**
 * Every block in the component that declares the --ml-* palette (light, OS
 * dark, data-theme dark), as [custom property => hex] maps.
 *
 * @return list<array<string, string>>
 */
function signupPalettes(): array
{
    preg_match_all('/\{[^{}]*--ml-fg:[^{}]*\}/', signupComponentSource(), $blocks);

    return array_map(function (string $block): array {
        preg_match_all('/--(ml-[a-z-]+):\s*(#[0-9a-fA-F]{6})\s*;/', $block, $matches);

        return array_combine($matches[1], $matches[2]);
    }, $blocks[0]);
}

test('every visible control has a label bound to it', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<label class="ml-signup__label" for="mailing-list-email">')
        ->toContain('id="mailing-list-email"')
        ->toContain('<label for="mailing-list-consent">')
        ->toContain('id="mailing-list-consent"')
        ->toContain('aria-labelledby="mailing-list-heading"')
        ->toContain('id="mailing-list-heading"')
        ->toMatch('/aria-describedby="mailing-list-email-hint\s*"/')
        ->toContain('id="mailing-list-email-hint"')
        ->toContain('<button class="ml-signup__button" type="submit">');
});

test('the honeypot field is out of the tab order and hidden from assistive technology', function () {
    $html = $this->get('/')->getContent();
    $field = config('mailing-list.honeypot_field');

    expect($html)
        ->toContain('<div class="ml-signup__trap" aria-hidden="true">')
        ->toMatch('/id="mailing-list-'.preg_quote($field, '/').'"[^>]*tabindex="-1"/s');
});

test('a failed submission shows a focusable error summary that links to each failing field', function () {
    Mail::fake();

    $html = $this->followingRedirects()
        ->from('/')
        ->post(route('mailing-list.store'), signupPayload(['email' => 'not-an-address', 'consent' => null]))
        ->assertOk()
        ->getContent();

    // The summary is announced, takes focus without JavaScript, and counts the problems.
    expect($html)
        ->toMatch('/<div class="ml-signup__message ml-signup__message--error" role="alert" tabindex="-1" autofocus>/')
        ->toContain('There are 2 problems with your submission.');

    // Each summary link targets a control that exists on the page.
    expect($html)
        ->toContain('<a href="#mailing-list-email">')
        ->toContain('<a href="#mailing-list-consent">');

    // Each failing control is flagged and points at its own message.
    expect($html)
        ->toMatch('/id="mailing-list-email"[^>]*aria-describedby="mailing-list-email-hint\s+mailing-list-email-error\s*"[^>]*aria-invalid="true"/s')
        ->toContain('id="mailing-list-email-error"')
        ->toMatch('/id="mailing-list-consent"[^>]*aria-describedby="\s*mailing-list-consent-error\s*"[^>]*aria-invalid="true"/s')
        ->toContain('id="mailing-list-consent-error"');

    Mail::assertNothingSent();
});

test('the outcome message after a valid submission is announced and takes focus', function () {
    Mail::fake();

    $html = $this->followingRedirects()
        ->post(route('mailing-list.store'), signupPayload())
        ->assertOk()
        ->getContent();

    expect($html)->toMatch('/class="ml-signup__message ml-signup__message--ok"\s+role="alert"\s+tabindex="-1"\s+autofocus/');
});

test('keyboard focus is drawn on every interactive element and never removed', function () {
    $css = signupComponentSource();

    expect($css)
        ->toMatch('/\.ml-signup :is\(input, button, a\):focus-visible\s*\{\s*outline: 3px solid var\(--ml-accent\);\s*outline-offset: 2px;/')
        ->not->toMatch('/outline:\s*(none|0)\b/');
});

test('reduced-motion preference turns transitions and animations off', function () {
    expect(signupComponentSource())->toMatch(
        '/@media \(prefers-reduced-motion: reduce\)\s*\{\s*\.ml-signup \*\s*\{\s*transition-duration: 0ms !important;\s*animation-duration: 0ms !important;/'
    );
});

test('forced-colors mode keeps borders and the focus ring on system colors', function () {
    preg_match('/@media \(forced-colors: active\)\s*\{(.*?)\n        \}/s', signupComponentSource(), $block);

    expect($block[1] ?? '')
        ->toContain('border: 1px solid CanvasText')
        ->toContain('color: ButtonText')
        ->toContain('background: ButtonFace')
        ->toContain('outline: 3px solid Highlight');
});

test('every palette pair meets WCAG AA contrast in the light and dark schemes', function () {
    $palettes = signupPalettes();

    // Light, operating-system dark, and data-theme dark.
    expect($palettes)->toHaveCount(3);

    foreach ($palettes as $palette) {
        // Text on the surface: 4.5:1 (WCAG 1.4.3).
        foreach (['ml-fg', 'ml-muted', 'ml-error', 'ml-success'] as $text) {
            expect(contrastRatio($palette[$text], $palette['ml-bg']))->toBeGreaterThanOrEqual(4.5);
        }

        // Button label on the button fill: 4.5:1.
        expect(contrastRatio($palette['ml-accent-fg'], $palette['ml-accent']))->toBeGreaterThanOrEqual(4.5);

        // Input border and focus ring against the surface: 3:1 (WCAG 1.4.11).
        expect(contrastRatio($palette['ml-border'], $palette['ml-bg']))->toBeGreaterThanOrEqual(3.0);
        expect(contrastRatio($palette['ml-accent'], $palette['ml-bg']))->toBeGreaterThanOrEqual(3.0);
    }
});
