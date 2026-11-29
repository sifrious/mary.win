<?php

declare(strict_types=1);

use App\Livewire\Games\FourLetterWords;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;

// R1 — the game page loads with the component mounted.
it('R1 renders the game page', function () {
    $this->withoutVite();

    $this->get('/games/four-letter-words')
        ->assertOk()
        ->assertSeeInOrder(['FOUR·LETTER·WORDS', '← mary.win'])
        ->assertSee('SIGN UP FOR EMAILS →')
        ->assertSee('href="https://clever.mary.win/#subscribe"', false)
        ->assertSeeLivewire(FourLetterWords::class);
});

// #17 — one landmark holding both stages, and a polite live region for outcomes.
it('renders one main with both stages and a polite live region', function () {
    $this->withoutVite();

    $html = $this->get('/games/four-letter-words')->assertOk()->getContent();

    expect(substr_count($html, '<main'))->toBe(1)
        ->and(substr_count($html, '<section class="flw__stage"'))->toBe(2)
        ->and($html)->toContain('aria-live="polite"')
        ->and($html)->toContain('x-text="announcement()"')
        ->and($html)->toContain('@media (prefers-reduced-motion: reduce)');
});

// R2 — the first real word begins the run at streak one.
it('R2 begins the run at streak one on the first real word', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'CARE')
        ->assertReturned(['ok' => true, 'streak' => 1])
        ->assertSet('played', ['CARE']);
});

// R4 — a first word that is not real ends the run at streak zero.
it('R4 ends the run when the first word is not real', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'ZZZZ')
        ->assertReturned(['ok' => false, 'reason' => 'not_a_word', 'streak' => 0, 'log' => []])
        ->assertSet('played', []);
});

// R3 — a legal one-letter change advances the streak.
it('R3 advances on a legal one-letter change', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'CARE')
        ->call('submit', 'CARD')
        ->assertReturned(['ok' => true, 'streak' => 2])
        ->assertSet('played', ['CARE', 'CARD']);
});

// R5 — changing more than one letter ends the run.
it('R5 ends the run on a multi-letter jump', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'CARE')
        ->call('submit', 'WORD')
        ->assertReturned(fn ($v) => $v['ok'] === false && $v['reason'] === 'not_one_change');
});

// R6 — replaying an earlier word ends the run.
it('R6 ends the run on a repeat', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'CARE')
        ->call('submit', 'CORE')
        ->call('submit', 'CARE')
        ->assertReturned(fn ($v) => $v['ok'] === false && $v['reason'] === 'repeat');
});

// R7 — on a loss, the run log comes back most-recent-first with the final streak.
it('R7 returns the run log most-recent-first when the run ends', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'CARE')
        ->call('submit', 'CARD')
        ->call('submit', 'ZZZZ')
        ->assertReturned(fn ($v) => $v['ok'] === false
            && $v['log'] === ['CARD', 'CARE']
            && $v['streak'] === 2);
});

// R8 — play again starts a fresh run.
it('R8 starts a fresh run on play again', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'CARE')
        ->call('playAgain')
        ->assertSet('played', []);
});

// Malformed input is ignored at the parse guard, never reaching the core.
it('ignores malformed input without ending the run', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'CARE')
        ->call('submit', 'CA')
        ->assertReturned(['ok' => false, 'ignored' => true])
        ->assertSet('played', ['CARE']);
});

// The run is server-held: a client cannot rewrite it.
it('rejects a client update to the played words', function () {
    Livewire::test(FourLetterWords::class)
        ->call('submit', 'CARE')
        ->set('played', ['CORE', 'WORE']);
})->throws(CannotUpdateLockedPropertyException::class);

it('keeps the server run intact after a rejected client update', function () {
    $component = Livewire::test(FourLetterWords::class)->call('submit', 'CARE');

    try {
        $component->set('played', []);
    } catch (CannotUpdateLockedPropertyException) {
    }

    $component->assertSet('played', ['CARE'])
        ->call('submit', 'CARD')
        ->assertReturned(['ok' => true, 'streak' => 2])
        ->assertSet('played', ['CARE', 'CARD']);
});

// A stored run that no longer parses is discarded, not a 500.
it('ignores a submit against an unparseable stored run and resets it', function (array $stored) {
    $component = new FourLetterWords;
    $component->played = $stored;

    expect($component->submit('CARE'))->toBe(['ok' => false, 'ignored' => true])
        ->and($component->played)->toBe([]);
    expect($component->submit('CARE'))->toBe(['ok' => true, 'streak' => 1])
        ->and($component->played)->toBe(['CARE']);
})->with([
    'short word' => [['CARE', 'CA']],
    'non-letters' => [['C4RE']],
    'non-string' => [[['CARE']]],
]);
