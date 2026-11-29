<?php

declare(strict_types=1);

namespace LicensePlates\Core;

/**
 * The reference set of real words (STATE.md: Word) — any length, unlike four-letter-words.
 * Immutable, read-only, never produced by play. Built from plain strings so the shell loads
 * the real list and tests inject a tiny fixture — the core never reads a file.
 *
 * It also answers the dealing question (R20, STATE.md: is_solvable): does any word here
 * satisfy a plate's word-shape rules? That check runs as one compiled pattern over a
 * newline-joined copy of the list, built lazily on first use and kept for the object's
 * lifetime — a memo of a pure function of the word set, so results never depend on it.
 */
final class Dictionary
{
    /** @var array<string, true> lowercased word => present */
    private readonly array $words;

    /** The words joined by "\n", with a leading and trailing "\n"; built on first use. */
    private ?string $haystack = null;

    /** @var list<string>|null the words in insertion order; built on first use. */
    private ?array $list = null;

    /** @param iterable<string> $words */
    public function __construct(iterable $words)
    {
        $set = [];

        foreach ($words as $word) {
            $word = strtolower(trim($word));

            if ($word !== '') {
                $set[$word] = true;
            }
        }

        $this->words = $set;
    }

    public function contains(string $word): bool
    {
        return isset($this->words[strtolower($word)]);
    }

    public function count(): int
    {
        return count($this->words);
    }

    /**
     * STATE.md: is_solvable — some word here carries the plate letters in order (R9) and,
     * when Rob's Rule is active, also begins with the first and ends with the last (R11).
     * Exactly equivalent to scanning every word with {@see Plate::lettersAppearInOrderIn()}
     * and {@see Plate::anchorsSatisfiedBy()}, but stops at the first match.
     */
    public function hasAcceptedWordFor(Plate $plate, bool $robsRuleActive): bool
    {
        $letters = str_split(strtolower($plate->letters));

        if ($letters === [] || $letters === ['']) {
            return $this->words !== [];
        }

        $quoted = array_map(fn (string $c) => preg_quote($c, '/'), $letters);

        if ($robsRuleActive && count($quoted) === 1) {
            // one letter: the word begins and ends with it (possibly the same character).
            $pattern = '/^'.$quoted[0].'(?:[^\n]*'.$quoted[0].')?$/m';
        } elseif ($robsRuleActive) {
            // ^first …middle… last$ — one line, first and last characters pinned.
            $last = array_pop($quoted);
            $first = array_shift($quoted);
            $body = $first;

            foreach ($quoted as $c) {
                $body .= '[^\n]*?'.$c;
            }

            $pattern = '/^'.$body.'[^\n]*'.$last.'$/m';
        } else {
            // the letters in order anywhere within one line.
            $pattern = '/'.implode('[^\n]*?', $quoted).'/';
        }

        return preg_match($pattern, $this->haystack()) === 1;
    }

    /**
     * The deal's fallback (R20): letters taken from a real word so the plate is solvable
     * whether or not Rob's Rule is active — the word's first ($count − 1) letters and its
     * last letter. Starts at word $start (mod the list size) and walks forward to the first
     * all-letter word of at least $count letters. Null when no word qualifies.
     */
    public function lettersFromWord(int $count, int $start): ?string
    {
        $list = $this->list ??= array_keys($this->words);
        $n = count($list);

        for ($i = 0; $i < $n; $i++) {
            $word = (string) $list[($start + $i) % $n];

            if (strlen($word) >= $count && preg_match('/^[a-z]+$/', $word) === 1) {
                return strtoupper(substr($word, 0, $count - 1).substr($word, -1));
            }
        }

        return null;
    }

    private function haystack(): string
    {
        return $this->haystack ??= "\n".implode("\n", array_map('strval', array_keys($this->words)))."\n";
    }
}
