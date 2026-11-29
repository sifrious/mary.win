<?php

declare(strict_types=1);

namespace App\Games\LicensePlates;

/**
 * The shell's only source of variation: one seed per deal. Resolved from the container so
 * tests can bind a fixed sequence; the client never chooses a seed.
 */
class SeedSource
{
    public function next(): int
    {
        return random_int(1, 0x7FFFFFFF);
    }
}
