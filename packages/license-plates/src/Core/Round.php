<?php

declare(strict_types=1);

namespace LicensePlates\Core;

/**
 * One round in play (STATE.md: Round): the plate, when it started, the timer in force for
 * it, whether the player has finished it, and the words accepted so far. Immutable —
 * {@see play()} and {@see finish()} return new Rounds. Expiry is derived from the clock the
 * shell passes in and the round's own timer, never from the current Settings: a timer
 * change during a round applies to the next round (R18, C11). The core never reads time.
 */
final class Round
{
    /** @param list<string> $played */
    private function __construct(
        public readonly Plate $plate,
        public readonly int $startedAtMs,
        public readonly ?int $timerSeconds,
        public readonly bool $ended,
        public readonly array $played,
    ) {}

    /** $timerSeconds is the timer in force at the deal: null for no timer. */
    public static function begin(Plate $plate, int $nowMs, ?int $timerSeconds): self
    {
        return new self($plate, $nowMs, $timerSeconds, false, []);
    }

    /** Rebuild from shell-held primitives (Livewire hydration). @param list<string> $played */
    public static function restore(Plate $plate, int $startedAtMs, ?int $timerSeconds, bool $ended, array $played): self
    {
        return new self($plate, $startedAtMs, $timerSeconds, $ended, array_values($played));
    }

    /** Return a new round with $word recorded; the original is untouched. */
    public function play(string $word): self
    {
        return new self($this->plate, $this->startedAtMs, $this->timerSeconds, $this->ended, [...$this->played, $word]);
    }

    /** R16: the player ends the round by choice. */
    public function finish(): self
    {
        return new self($this->plate, $this->startedAtMs, $this->timerSeconds, true, $this->played);
    }

    /** C7: has this exact word already been accepted this round? */
    public function contains(string $word): bool
    {
        return in_array(strtolower($word), $this->played, true);
    }

    /** STATE.md: is_expired — R18, with the clock as an input and the round's own timer. */
    public function isExpired(int $nowMs): bool
    {
        return $this->timerSeconds !== null
            && ($nowMs - $this->startedAtMs) >= $this->timerSeconds * 1000;
    }

    /** STATE.md: round_over — finished by choice or by the timer. */
    public function isOver(int $nowMs): bool
    {
        return $this->ended || $this->isExpired($nowMs);
    }

    /** STATE.md: seconds_remaining — countdown display only; null when the round has no timer. */
    public function secondsRemaining(int $nowMs): ?int
    {
        if ($this->timerSeconds === null) {
            return null;
        }

        return max(0, $this->timerSeconds - intdiv($nowMs - $this->startedAtMs, 1000));
    }

    /** Derived: the round's score (STATE.md: round_score). */
    public function score(): int
    {
        return Score::forRound($this->played);
    }
}
