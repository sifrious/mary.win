<?php

namespace App\Tuitor;

/**
 * How to install tuitor, and an optional catalog address, from config.
 *
 * The install command is blank until the first public release (Linear MME-8169).
 * The pages print commands only when it is set, so nothing on them points at a
 * download that doesn't exist. tuitor has a built-in catalog address, so the
 * catalog setting is optional: when set, the pages add an `export TUITOR_CATALOG`
 * line that points tuitor somewhere else.
 */
class Install
{
    public const COMING = "There's no install command yet. It comes with tuitor's first public release.";

    private string $command;

    private string $catalog;

    public function __construct(?string $command = null, ?string $catalog = null)
    {
        $this->command = trim($command ?? (string) config('tuitor.install_command'));
        $this->catalog = trim($catalog ?? (string) config('tuitor.catalog'));
    }

    public function ready(): bool
    {
        return $this->command !== '';
    }

    /** Whether the pages should tell learners to point tuitor at a catalog other than its built-in one. */
    public function hasCatalog(): bool
    {
        return $this->catalog !== '';
    }

    public function command(): string
    {
        return $this->command;
    }

    /** The line a learner runs to point `tuitor start <pack>` at this catalog instead of the built-in one. */
    public function catalogLine(): string
    {
        $value = preg_match('#^[A-Za-z0-9_./:@%+=,-]+$#D', $this->catalog) === 1
            ? $this->catalog
            : escapeshellarg($this->catalog);

        return 'export TUITOR_CATALOG='.$value;
    }
}
