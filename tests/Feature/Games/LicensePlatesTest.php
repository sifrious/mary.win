<?php

declare(strict_types=1);

use App\Games\LicensePlates\SeedSource;
use App\Livewire\Games\LicensePlates;
use LicensePlates\Art\Backgrounds;
use LicensePlates\Core\Plate;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/** Bind the shell's seed source to a fixed sequence (the last seed repeats once exhausted). */
function lpSeeds(int ...$seeds): void
{
    app()->instance(SeedSource::class, new class($seeds) extends SeedSource
    {
        /** @param list<int> $seeds */
        public function __construct(private array $seeds) {}

        public function next(): int
        {
            return count($this->seeds) > 1 ? array_shift($this->seeds) : $this->seeds[0];
        }
    });
}

/**
 * Deal a known PA plate through the real actions so word rules are deterministic against the
 * real ENABLE list: seeds 8712 and 24786 both deal MZE (numbers 6651 and 4304).
 */
function lpWithPlate(int $seed = 8712): Testable
{
    lpSeeds($seed);

    $component = Livewire::test(LicensePlates::class)
        ->call('selectState', 'PA')
        ->call('newPlate');

    expect($component->get('plate')['letters'])->toBe('MZE');

    return $component;
}

/** Capture the last method return value from a Livewire test component. */
function lpReturn(Testable $component): array
{
    $captured = null;
    $component->assertReturned(function ($r) use (&$captured) {
        $captured = $r;

        return true;
    });

    return $captured;
}

// R1 — the game page loads with the component mounted.
it('R1 renders the game page', function () {
    $this->withoutVite();

    $this->get('/games/license-plates')
        ->assertOk()
        ->assertSeeLivewire(LicensePlates::class);
});

// R2/R4 — a selected state's plate matches its pattern (PA: 3 letters, 4 numbers).
it('R2 generates a plate matching the selected state pattern', function () {
    lpSeeds(7);

    Livewire::test(LicensePlates::class)
        ->call('selectState', 'PA')
        ->call('newPlate')
        ->assertReturned(function (array $res) {
            return $res['ok'] === true
                && $res['plate']['code'] === 'PA'
                && strlen($res['plate']['letters']) === 3
                && count($res['plate']['cells']) === 7;
        });
});

// R3 — the same seed reproduces the same plate; different seeds vary.
it('R3 plates are deterministic per seed and vary across seeds', function () {
    lpSeeds(7, 7, 8);
    $component = Livewire::test(LicensePlates::class)->call('selectState', 'PA');

    $a = lpReturn($component->call('newPlate'));
    $b = lpReturn($component->call('newPlate'));
    $c = lpReturn($component->call('newPlate'));

    expect($a['plate']['letters'])->toBe($b['plate']['letters'])
        ->and($a['plate']['letters'] === $c['plate']['letters'] && $a['plate']['cells'] === $c['plate']['cells'])->toBeFalse();
});

// R5/R7 — with exclude-two active, random draws avoid two-letter states.
it('R5 honors the letter preference on random draws', function () {
    lpSeeds(...range(1, 15));
    $component = Livewire::test(LicensePlates::class)->call('setLetterPreference', true, false);

    foreach (range(1, 15) as $_) {
        $res = lpReturn($component->call('newPlate'));
        expect(strlen($res['plate']['letters']))->not->toBe(2);
    }
});

// R6 — picking a state clears the preference, and vice versa (C1).
it('R6 keeps state pick and letter preference mutually exclusive', function () {
    Livewire::test(LicensePlates::class)
        ->call('setLetterPreference', true, false)
        ->assertSet('excludeTwoLetter', true)
        ->call('selectState', 'PA')
        ->assertSet('selectedStateCode', 'PA')
        ->assertSet('excludeTwoLetter', false)
        ->call('setLetterPreference', false, true)
        ->assertSet('selectedStateCode', null)
        ->assertSet('excludeMoreThanTwoLetter', true);
});

// R8 — excluding 3+-letter plates leaves only short-lettered states eligible.
it('R8 only short-lettered plates remain under exclude-more-than-two', function () {
    lpSeeds(...range(1, 10));
    $component = Livewire::test(LicensePlates::class)->call('setLetterPreference', false, true);

    foreach (range(1, 10) as $_) {
        $res = lpReturn($component->call('newPlate'));
        expect(strlen($res['plate']['letters']))->toBeLessThanOrEqual(2);
    }
});

// R9/R14 — an in-order word is accepted for one point.
it('R9 accepts a word carrying the plate letters in order', function () {
    lpWithPlate()
        ->call('submit', 'amazed')
        ->assertReturned(['ok' => true, 'word' => 'amazed', 'points' => 1, 'score' => 1])
        ->assertSet('played', ['amazed']);
});

// R13 — refusals name the rule that was broken.
it('R13 refuses out-of-order and unreal words with the failed rule', function () {
    lpWithPlate()
        ->call('submit', 'zema')
        ->assertReturned(fn (array $r) => $r['ok'] === false && $r['reason'] === 'letters_out_of_order');

    lpWithPlate()
        ->call('submit', 'mze')
        ->assertReturned(fn (array $r) => $r['ok'] === false && $r['reason'] === 'not_a_word');
});

// R10 — only real words are recorded.
it('R10 records nothing for an unreal word', function () {
    lpWithPlate()
        ->call('submit', 'mze')
        ->assertSet('played', []);
});

// R11 — Rob's Rule requires the anchors.
it("R11 enforces Rob's Rule anchors when enabled", function () {
    lpWithPlate()
        ->call('setRobsRule', true)
        ->call('submit', 'maze')
        ->assertReturned(fn (array $r) => $r['ok'] === true)
        ->call('submit', 'amazed')
        ->assertReturned(fn (array $r) => $r['ok'] === false && $r['reason'] === 'robs_rule');
});

// R12 — Rob's Rule cannot be enabled on a two-letter plate (Illinois: LLNNNNN).
it("R12 refuses Rob's Rule on a two-letter plate", function () {
    lpSeeds(7);

    Livewire::test(LicensePlates::class)
        ->call('selectState', 'IL')
        ->call('newPlate')
        ->call('setRobsRule', true)
        ->assertReturned(['ok' => false, 'reason' => 'robs_rule_needs_three_letters'])
        ->assertSet('robsRuleEnabled', false);
});

// R15 — eight or more letters earns two points.
it('R15 awards two points for an eight-plus-letter word', function () {
    lpWithPlate()
        ->call('submit', 'magazine')
        ->assertReturned(['ok' => true, 'word' => 'magazine', 'points' => 2, 'score' => 2]);
});

// R16/R17 — finishing reports score and played words, and reveals nothing else.
it('R16 reports score and words on finish, revealing no unplayed word', function () {
    lpWithPlate()
        ->call('submit', 'magazine')
        ->call('submit', 'maze')
        ->call('finish')
        ->assertReturned(function (array $r) {
            return $r === ['ok' => true, 'score' => 3, 'words' => ['magazine', 'maze']];
        });
});

// R18 — after the round's timer expires, submissions are refused.
it('R18 refuses words after the timer expires', function () {
    $this->freezeTime();

    lpSeeds(7);

    $component = Livewire::test(LicensePlates::class)
        ->call('setTimer', true, 10)
        ->call('newPlate')
        ->assertReturned(fn (array $r) => $r['timer_seconds'] === 10);

    $this->travel(11)->seconds();

    $component->call('submit', 'maze')
        ->assertReturned(fn (array $r) => $r['ok'] === false && $r['reason'] === 'round_over');
});

// R18/C11 (issue #10) — changing or disabling the timer mid-round does not move this
// round's expiry; the change applies to the next round.
it('R18 a mid-round timer change applies to the next round only', function () {
    foreach ([[true, 600], [false, null]] as [$enabled, $seconds]) {
        $this->freezeTime();
        lpSeeds(7, 8);

        $component = Livewire::test(LicensePlates::class)
            ->call('setTimer', true, 10)
            ->call('newPlate')
            ->call('setTimer', $enabled, $seconds)
            ->assertReturned(fn (array $r) => $r['ok'] === true)
            ->assertSet('roundTimerSeconds', 10);

        $this->travel(11)->seconds();

        $component->call('submit', 'maze')
            ->assertReturned(fn (array $r) => $r['reason'] === 'round_over')
            ->call('newPlate')
            ->assertReturned(fn (array $r) => $r['timer_seconds'] === $seconds);
    }
});

// R18/C11 — turning the timer on mid-round does not put an untimed round on a clock.
it('R18 enabling the timer mid-round leaves the current round untimed', function () {
    $this->freezeTime();
    lpSeeds(7);

    $component = Livewire::test(LicensePlates::class)
        ->call('newPlate')
        ->call('setTimer', true, 1);

    $this->travel(30)->seconds();

    $component->call('submit', 'zzzz')
        ->assertReturned(fn (array $r) => $r['ok'] === false && $r['reason'] !== 'round_over');
});

// R19 — plate numbers never affect the judgment (two MZE plates, different numbers).
it('R19 judges identically whatever the plate numbers are', function () {
    $first = lpWithPlate(8712);
    $second = lpWithPlate(24786);

    expect($first->get('plate')['numbers'])->not->toBe($second->get('plate')['numbers'])
        ->and(lpReturn($first->call('submit', 'amazed')))->toBe(lpReturn($second->call('submit', 'amazed')));
});

// C7 — a word scores once.
it('C7 refuses a repeated word', function () {
    lpWithPlate()
        ->call('submit', 'maze')
        ->call('submit', 'maze')
        ->assertReturned(fn (array $r) => $r['ok'] === false && $r['reason'] === 'already_played')
        ->assertSet('played', ['maze']);
});

// Guard — no round yet.
it('refuses a submission before any plate exists', function () {
    Livewire::test(LicensePlates::class)
        ->call('submit', 'maze')
        ->assertReturned(['ok' => false, 'reason' => 'no_round']);
});

/** The first packaged word the plate's own R9/R11 checks accept, scanning the list in order. */
function lpFirstAcceptedWord(array $plate, bool $robs): ?string
{
    static $words = null;
    $words ??= file(base_path('packages/license-plates/resources/words.txt'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $p = new Plate($plate['code'], $plate['letters'], '');

    foreach ($words as $word) {
        if ($p->lettersAppearInOrderIn($word) && (! $robs || $p->anchorsSatisfiedBy($word))) {
            return $word;
        }
    }

    return null;
}

// R20/C10 (issue #6) — every dealt plate, over many seeds, has a word the server accepts,
// with and without Rob's Rule.
it('R20 deals only plates that have an accepted word', function () {
    foreach ([false, true] as $robs) {
        lpSeeds(...range(1, 40));
        $component = Livewire::test(LicensePlates::class);

        if ($robs) {
            $component->call('setRobsRule', true);
        }

        foreach (range(1, 40) as $seed) {
            $deal = lpReturn($component->call('newPlate'));
            $word = lpFirstAcceptedWord($deal['plate'], $robs && $deal['robs_available']);

            expect($word)->not->toBeNull("seed {$seed} dealt {$deal['plate']['code']} {$deal['plate']['letters']}");

            $component->call('submit', $word)
                ->assertReturned(fn (array $r) => $r['ok'] === true);
        }
    }
});

// Issue #10 (UI) — the timer controls are disabled while a round is in play, and the settings
// rejection path restores the controls (syncBack is no longer a no-op).
it('R18 renders the timer controls disabled during play and restores refused settings', function () {
    $this->withoutVite();

    $this->get('/games/license-plates')
        ->assertOk()
        ->assertSee('x-model="timerOn" @change="pickTimer()" :disabled="status === \'playing\'"', false)
        ->assertSee(':disabled="!timerOn || status === \'playing\'"', false)
        ->assertSee('this.timerOn = c.timerOn;', false)
        ->assertDontSee('/* x-model bindings re-read mirrors */', false);
});

// Server-held state is locked: a client update to any server-owned property is refused.
it('refuses a client update to every server-owned property', function (string $property, mixed $value) {
    $component = lpWithPlate();
    $before = $component->get($property);

    expect(fn () => $component->set($property, $value))
        ->toThrow(CannotUpdateLockedPropertyException::class, "Cannot update locked property: [{$property}]");

    expect($component->get($property))->toBe($before);
})->with([
    'selectedStateCode' => ['selectedStateCode', 'NJ'],
    'excludeTwoLetter' => ['excludeTwoLetter', true],
    'excludeMoreThanTwoLetter' => ['excludeMoreThanTwoLetter', true],
    'robsRuleEnabled' => ['robsRuleEnabled', true],
    'timerEnabled' => ['timerEnabled', true],
    'timerSeconds' => ['timerSeconds', 1],
    'plate' => ['plate', ['state_code' => 'PA', 'letters' => 'AAA', 'numbers' => '0000']],
    'startedAtMs' => ['startedAtMs', 1],
    'roundTimerSeconds' => ['roundTimerSeconds', 1],
    'ended' => ['ended', false],
    'played' => ['played', []],
]);

// The client cannot choose the seed: an extra argument to newPlate is ignored.
it('ignores a client-supplied seed', function () {
    lpSeeds(8712);

    Livewire::test(LicensePlates::class)
        ->call('selectState', 'PA')
        ->call('newPlate', 3)
        ->assertReturned(fn (array $r) => $r['plate']['letters'] === 'MZE');
});

// With everything locked, normal play still works end to end through the actions.
it('plays a full round through the actions with locked state', function () {
    lpWithPlate()
        ->call('setRobsRule', true)
        ->assertSet('robsRuleEnabled', true)
        ->call('submit', 'maze')
        ->assertReturned(['ok' => true, 'word' => 'maze', 'points' => 1, 'score' => 1])
        ->call('finish')
        ->assertReturned(['ok' => true, 'score' => 1, 'words' => ['maze']])
        ->assertSet('ended', true)
        ->call('submit', 'mazes')
        ->assertReturned(fn (array $r) => $r['reason'] === 'round_over');
});

// Issue #17 (License Plate part) — one <main> holding the three stages, polite live regions
// for the message, score and round result, a non-live countdown, and a labelled word input.
it('renders one main with three stages, live regions and a labelled word input', function () {
    $this->withoutVite();

    $html = $this->get('/games/license-plates')->assertOk()->getContent();

    expect(substr_count($html, '<main'))->toBe(1)
        ->and(substr_count($html, '</main>'))->toBe(1)
        ->and(preg_match_all('/<section class="lpg__stage"/', $html))->toBe(3)
        ->and($html)->toMatch('/<p class="lpg__message"[^>]*aria-live="polite"/')
        ->and($html)->toMatch('/<span aria-live="polite" aria-atomic="true">SCORE/')
        ->and($html)->toMatch('/<p class="lpg__sr" role="status" aria-live="polite"[^>]*x-text="announcement"/')
        ->and($html)->toMatch('/class="lpg__timer" role="timer" aria-live="off"/')
        ->and($html)->toContain('<label for="lpg-word"')
        ->and($html)->toContain('<input id="lpg-word"');

    // the stages sit inside the one main
    $main = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
    expect(preg_match_all('/<section class="lpg__stage"/', $main))->toBe(3);
});

it('deals a Pennsylvania plate with its yellow background and dark letters', function () {
    lpSeeds(8712);

    Livewire::test(LicensePlates::class)
        ->call('selectState', 'PA')
        ->call('newPlate')
        ->assertReturned(function (array $res) {
            return $res['ok'] === true
                && $res['plate']['code'] === 'PA'
                && $res['plate']['background'] === '/games/license-plates/plates/pa.svg'
                && $res['plate']['ink'] === 'dark'
                && $res['plate']['field'] === Backgrounds::field('PA');
        });
});

it('deals a California plate with light letters on the blue field', function () {
    lpSeeds(7);

    Livewire::test(LicensePlates::class)
        ->call('selectState', 'CA')
        ->call('newPlate')
        ->assertReturned(function (array $res) {
            return $res['ok'] === true
                && $res['plate']['code'] === 'CA'
                && $res['plate']['background'] === '/games/license-plates/plates/ca.svg'
                && $res['plate']['ink'] === 'light';
        });
});

it('deals a District of Columbia plate on its background', function () {
    lpSeeds(7);

    Livewire::test(LicensePlates::class)
        ->call('selectState', 'DC')
        ->call('newPlate')
        ->assertReturned(function (array $res) {
            return $res['ok'] === true
                && $res['plate']['code'] === 'DC'
                && $res['plate']['background'] === '/games/license-plates/plates/dc.svg'
                && strlen($res['plate']['letters']) === 2
                && count($res['plate']['cells']) === 6;
        });
});
