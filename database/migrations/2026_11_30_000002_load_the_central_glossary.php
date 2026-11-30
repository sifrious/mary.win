<?php

use Database\Seeders\GlossarySeeder;
use Illuminate\Database\Migrations\Migration;

/**
 * Loads database/data/glossary.json into the glossary tables, so a deploy that
 * runs `migrate` ends with a populated glossary and nobody has to run a seeder
 * on the server. The seeder is idempotent; later data changes ship as a new
 * migration like this one, or by running `db:seed --class=GlossarySeeder`.
 *
 * Skipped under test: the suite seeds the glossary itself where it needs it.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        (new GlossarySeeder)->run();
    }

    public function down(): void
    {
        // The rows go when the tables do.
    }
};
