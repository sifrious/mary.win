<?php

declare(strict_types=1);

/** The real packaged reference data, validated against STATE.md's constraints. */
function lpRawFormats(): array
{
    return require __DIR__.'/../resources/state-formats.php';
}

// C8: the 50 states plus D.C., unique codes.
test('C8 fifty states plus DC with unique codes', function () {
    $codes = array_column(lpRawFormats(), 'code');

    expect(count($codes))->toBe(51)
        ->and(count(array_unique($codes)))->toBe(51)
        ->and($codes)->toContain('DC');
});

// C9: every pattern carries at least one letter slot.
test('C9 every pattern has at least one letter slot', function () {
    foreach (lpRawFormats() as $format) {
        expect(substr_count($format['pattern'], 'L'))->toBeGreaterThanOrEqual(1);
    }
});

// Patterns are strictly over {L, N}.
test('patterns use only L and N', function () {
    foreach (lpRawFormats() as $format) {
        expect(preg_match('/^[LN]+$/', $format['pattern']))->toBe(1);
    }
});
