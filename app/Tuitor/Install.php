<?php

namespace App\Tuitor;

/**
 * How to install tuitor and where its catalog is, from config.
 *
 * Both are blank until the first public release (Linear MME-8169). The pages
 * print a command only when both are set, so nothing on them points at a
 * download or a catalog that doesn't exist.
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
        return $this->command !== '' && $this->catalog !== '';
    }

    public function command(): string
    {
        return $this->command;
    }

    /** The line a learner runs so `tuitor start <pack>` can find packs by name. */
    public function catalogLine(): string
    {
        $value = preg_match('#^[A-Za-z0-9_./:@%+=,-]+$#D', $this->catalog) === 1
            ? $this->catalog
            : escapeshellarg($this->catalog);

        return 'export TUITOR_CATALOG='.$value;
    }
}
