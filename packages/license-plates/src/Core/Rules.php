<?php

declare(strict_types=1);

namespace LicensePlates\Core;

/**
 * The game's decisions: start a round (pick a state, fill its pattern from the seed) and
 * judge a submitted word. Pure — same inputs, same result; no time, no randomness, no I/O.
 * Time and the seed are parameters the shell passes in.
 *
 * Reject-reason precedence when more than one applies:
 * RoundOver → EmptyWord → AlreadyPlayed → LettersOutOfOrder → NotAWord → RobsRule.
 */
final class Rules
{
    private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    private const DIGITS = '0123456789';

    /** R20: how many seed-derived candidate plates a deal tries before the fallback. */
    public const MAX_DEAL_ATTEMPTS = 64;

    /**
     * R1–R5, R18, R20: begin a round — pick a state from the eligible set and deal a plate
     * matching its pattern (C4) that at least one word accepts under the settings in force
     * now (C10), all deterministically from the seed and the dictionary. The round keeps
     * the timer in force now (C11); later timer changes apply to the next round.
     *
     * The deal: successive candidates are drawn from the one seed stream; the first that is
     * solvable is dealt. After MAX_DEAL_ATTEMPTS unsolvable candidates the fallback takes the
     * letters from a real word chosen from the same stream ({@see Dictionary::lettersFromWord()}),
     * keeping the last candidate's numbers. If even that finds nothing (a dictionary with no
     * word long enough), the round is refused with NoSolvablePlate.
     */
    public function startRound(Settings $settings, Dictionary $dictionary, int $seed, int $nowMs, StateFormat ...$formats): StartResult
    {
        $eligible = $settings->eligibleAmong(...$formats);

        if ($eligible === []) {
            return StartResult::rejected(RejectReason::NoEligibleStates);
        }

        $rng = new Rng($seed);
        $format = $eligible[$rng->pickIndex(count($eligible))];

        $plate = null;

        for ($attempt = 0; $attempt < self::MAX_DEAL_ATTEMPTS; $attempt++) {
            $plate = $this->candidate($format, $rng);

            if ($dictionary->hasAcceptedWordFor($plate, $this->robsRuleActive($settings, $plate))) {
                return StartResult::ok(Round::begin($plate, $nowMs, $this->timerInForce($settings)));
            }
        }

        $letters = $dictionary->count() === 0
            ? null
            : $dictionary->lettersFromWord($format->letterCount(), $rng->pickIndex($dictionary->count()));

        if ($letters === null || $plate === null) {
            return StartResult::rejected(RejectReason::NoSolvablePlate);
        }

        return StartResult::ok(Round::begin(new Plate($format->code, $letters, $plate->numbers), $nowMs, $this->timerInForce($settings)));
    }

    /** R9–R15, R18: judge one submitted word against the round. */
    public function submit(Round $round, string $raw, Settings $settings, Dictionary $dictionary, int $nowMs): SubmitResult
    {
        if ($round->isOver($nowMs)) {
            return SubmitResult::rejected(RejectReason::RoundOver, $round);
        }

        $word = strtolower(trim($raw));

        if ($word === '') {
            return SubmitResult::rejected(RejectReason::EmptyWord, $round);
        }

        if ($round->contains($word)) {
            return SubmitResult::rejected(RejectReason::AlreadyPlayed, $round);
        }

        if (! $round->plate->lettersAppearInOrderIn($word)) {
            return SubmitResult::rejected(RejectReason::LettersOutOfOrder, $round);
        }

        if (! $dictionary->contains($word)) {
            return SubmitResult::rejected(RejectReason::NotAWord, $round);
        }

        if ($this->robsRuleActive($settings, $round->plate) && ! $round->plate->anchorsSatisfiedBy($word)) {
            return SubmitResult::rejected(RejectReason::RobsRule, $round);
        }

        return SubmitResult::ok($round->play($word), Score::forWord($word));
    }

    /** R18/C11: the timer a round is dealt with — fixed for that round's lifetime. */
    private function timerInForce(Settings $settings): ?int
    {
        return $settings->timerEnabled ? $settings->timerSeconds : null;
    }

    /** R11/R12: Rob's Rule applies only when enabled and the plate has 3+ letters. */
    private function robsRuleActive(Settings $settings, Plate $plate): bool
    {
        return $settings->robsRuleEnabled && $plate->robsRuleAvailable();
    }

    /** One candidate plate: fill the state's pattern from the next values of the stream. */
    private function candidate(StateFormat $format, Rng $rng): Plate
    {
        $letters = '';
        $numbers = '';

        foreach (str_split($format->pattern) as $slot) {
            if ($slot === 'L') {
                $letters .= self::LETTERS[$rng->pickIndex(26)];
            } else {
                $numbers .= self::DIGITS[$rng->pickIndex(10)];
            }
        }

        return new Plate($format->code, $letters, $numbers);
    }
}
