<?php

declare(strict_types=1);

use LicensePlates\Core\Dictionary;
use LicensePlates\Core\Plate;
use LicensePlates\Core\RejectReason;
use LicensePlates\Core\Rng;
use LicensePlates\Core\Rules;
use LicensePlates\Core\Settings;
use LicensePlates\Core\StateFormat;

/** @return list<string> the packaged ENABLE list, read once per test process. */
function lpDealWords(): array
{
    static $words = null;

    return $words ??= file(__DIR__.'/../resources/words.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
}

function lpDealDictionary(): Dictionary
{
    static $dictionary = null;

    return $dictionary ??= new Dictionary(lpDealWords());
}

/** The independent oracle: scan every word with the plate's own R9/R11 checks. */
function lpOracleWord(array $words, Plate $plate, bool $robs): ?string
{
    foreach ($words as $word) {
        if ($plate->lettersAppearInOrderIn($word) && (! $robs || $plate->anchorsSatisfiedBy($word))) {
            return $word;
        }
    }

    return null;
}

/** The letters of the first candidate a seed yields for a single-state pick (pickIndex(1) first). */
function lpFirstCandidate(int $seed, string $pattern): string
{
    $rng = new Rng($seed);
    $rng->pickIndex(1);
    $letters = '';

    foreach (str_split($pattern) as $slot) {
        $slot === 'L' ? $letters .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'[$rng->pickIndex(26)] : $rng->pickIndex(10);
    }

    return $letters;
}

function lpPaSettings(bool $robs = false): Settings
{
    $settings = Settings::defaults()->selectingState('PA', new StateFormat('PA', 'Pennsylvania', 'LLLNNNN'))->settings;

    return $robs ? $settings->withRobsRule(true, null)->settings : $settings;
}

// R20/C10: seed 4's first PA candidate is QOV, which no word contains in order — it is
// never dealt; the deal moves on to a solvable candidate.
test('R20 a known-unsolvable first candidate is never dealt', function () {
    expect(lpFirstCandidate(4, 'LLLNNNN'))->toBe('QOV')
        ->and(lpOracleWord(lpDealWords(), new Plate('PA', 'QOV', ''), false))->toBeNull();

    $plate = (new Rules)->startRound(lpPaSettings(), lpDealDictionary(), 4, 0, new StateFormat('PA', 'Pennsylvania', 'LLLNNNN'))->round->plate;

    expect($plate->letters)->not->toBe('QOV')
        ->and(strlen($plate->letters))->toBe(3)
        ->and(lpOracleWord(lpDealWords(), $plate, false))->not->toBeNull();
});

// R20/C10 + R11: seed 3's first candidate OWU is solvable without Rob's Rule (dealt) but not
// with it (skipped) — solvability is judged under the settings in force at the deal.
test("R20 the deal honours Rob's Rule when it is enabled", function () {
    $pa = new StateFormat('PA', 'Pennsylvania', 'LLLNNNN');

    expect(lpFirstCandidate(3, 'LLLNNNN'))->toBe('OWU');

    $plain = (new Rules)->startRound(lpPaSettings(), lpDealDictionary(), 3, 0, $pa)->round->plate;
    $robs = (new Rules)->startRound(lpPaSettings(robs: true), lpDealDictionary(), 3, 0, $pa)->round->plate;

    expect($plain->letters)->toBe('OWU')
        ->and($robs->letters)->not->toBe('OWU')
        ->and(lpOracleWord(lpDealWords(), $robs, true))->not->toBeNull();
});

// R3/R20: the deal is a pure function of (settings, dictionary, seed).
test('R20 the deal is deterministic for a seed and dictionary', function () {
    $nj = new StateFormat('NJ', 'New Jersey', 'LNNLLL');
    $settings = Settings::defaults()->selectingState('NJ', $nj)->settings->withRobsRule(true, null)->settings;

    foreach ([1, 2, 99, 123_456] as $seed) {
        $a = (new Rules)->startRound($settings, lpDealDictionary(), $seed, 0, $nj)->round->plate;
        $b = (new Rules)->startRound($settings, new Dictionary(lpDealWords()), $seed, 0, $nj)->round->plate;

        expect([$a->letters, $a->numbers])->toBe([$b->letters, $b->numbers]);
    }
});

// R20/C10: across many seeds and every letter count, each dealt plate has an accepted word.
test('R20 every dealt plate is solvable across seeds, with and without Rob\'s Rule', function () {
    $formats = [
        new StateFormat('DE', 'Delaware', 'LNNNNN'),
        new StateFormat('RI', 'Rhode Island', 'LLNNNN'),
        new StateFormat('PA', 'Pennsylvania', 'LLLNNNN'),
        new StateFormat('NJ', 'New Jersey', 'LNNLLL'),
    ];

    foreach ([false, true] as $robs) {
        $settings = $robs ? Settings::defaults()->withRobsRule(true, null)->settings : Settings::defaults();

        foreach (range(1, 60) as $seed) {
            $plate = (new Rules)->startRound($settings, lpDealDictionary(), $seed, 0, ...$formats)->round->plate;
            $active = $robs && $plate->robsRuleAvailable();

            expect(lpOracleWord(lpDealWords(), $plate, $active))->not->toBeNull("seed {$seed} dealt {$plate->letters}");
        }
    }
});

// The fast predicate agrees with the oracle scan, on solvable and unsolvable sequences alike.
test('is_solvable agrees with a full scan of the plate rules', function () {
    $words = ['maze', 'amazed', 'aba', 'abba', 'queue', 'xylophone', 'a', 'zz'];
    $dictionary = new Dictionary($words);
    $rng = new Rng(42);
    $alphabet = 'ABEMQUXZ';

    foreach (range(1, 400) as $_) {
        $length = 1 + $rng->pickIndex(4);
        $letters = '';
        for ($i = 0; $i < $length; $i++) {
            $letters .= $alphabet[$rng->pickIndex(strlen($alphabet))];
        }
        $plate = new Plate('PA', $letters, '');

        foreach ([false, true] as $robs) {
            expect($dictionary->hasAcceptedWordFor($plate, $robs))
                ->toBe(lpOracleWord($words, $plate, $robs) !== null, "{$letters} robs=".(int) $robs);
        }
    }
});

// R20 fallback: when no candidate in MAX_DEAL_ATTEMPTS is solvable, the letters come from a
// real word (its first n−1 letters and its last), so the plate is solvable either way.
test('R20 the fallback deals letters taken from a real word', function () {
    $dictionary = new Dictionary(['quizzical']);
    $pa = new StateFormat('PA', 'Pennsylvania', 'LLLNNNN');

    $round = (new Rules)->startRound(lpPaSettings(robs: true), $dictionary, 5, 0, $pa)->round;

    expect($round->plate->letters)->toBe('QUL')
        ->and(strlen($round->plate->numbers))->toBe(4)
        ->and($dictionary->hasAcceptedWordFor($round->plate, true))->toBeTrue();
});

// R20 fallback exhausted: no word long enough means no solvable plate exists — refuse.
test('R20 refuses to deal when the dictionary cannot solve any plate of that length', function () {
    $pa = new StateFormat('PA', 'Pennsylvania', 'LLLNNNN');

    foreach ([new Dictionary([]), new Dictionary(['ox', 'a'])] as $dictionary) {
        $result = (new Rules)->startRound(lpPaSettings(), $dictionary, 1, 0, $pa);

        expect($result->accepted())->toBeFalse()
            ->and($result->reason)->toBe(RejectReason::NoSolvablePlate);
    }
});
