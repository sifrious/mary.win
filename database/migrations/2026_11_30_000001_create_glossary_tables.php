<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The central glossary: the lexicographic core sketched for the clever/landing
 * research library, carried here so every course and talk defines a term once.
 *
 * A `concept` is a term of art. A `definition_cluster` is one disambiguated
 * sense of a headword; a cluster holds many `definition_statements`, one per
 * authored gloss. Concepts and clusters relate many-to-many. `citations` links
 * a statement (or any later knowledge entity) to a `research_sources` row,
 * which is what the bibliography page lists.
 *
 * Two columns beyond the original sketch, both on `definition_statements`:
 * `role` names which part of a full definition the statement is (definition,
 * kind, parts, behavior, boundary, instance, analogue), and `tags` names the
 * programming language or ecosystem it is written about (rust, php, laravel,
 * inertia). `definition_clusters.language` stays the human language (BCP-47).
 *
 * `citations.quote_id` is a plain column: mary.win carries no `quotes` table.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('concepts')) {
            Schema::create('concepts', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->unique();
                $table->string('term');
                $table->string('category', 24)->nullable(); // complexity|seam|principle|domain-term
                $table->string('epistemic_label', 16)->nullable(); // fact|opinion|synthesis
                $table->text('summary')->nullable();
                $table->foreignId('topic_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('coined_by_person_id')->nullable()->constrained('people')->nullOnDelete();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('definition_clusters')) {
            Schema::create('definition_clusters', function (Blueprint $table) {
                $table->id();
                $table->string('slug')->unique(); // the disambiguator, e.g. "lead-metal"
                $table->string('headword')->index(); // NOT unique: homographs share it
                $table->string('pronunciation')->nullable(); // IPA
                $table->string('language', 8)->default('en'); // BCP-47, the human language
                $table->string('sense_gloss')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('definition_statements')) {
            Schema::create('definition_statements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('definition_cluster_id')->constrained()->cascadeOnDelete();
                $table->string('role', 16)->default('definition'); // definition|kind|parts|behavior|boundary|instance|analogue
                $table->string('part_of_speech', 16)->nullable();
                $table->text('body');
                $table->json('tags')->nullable(); // programming language or ecosystem: rust|php|laravel|inertia
                $table->string('origin')->nullable(); // which course file authored it
                $table->foreignId('research_source_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedBigInteger('code_symbol_id')->nullable(); // soft ref to landing's code_symbols
                $table->json('syntax')->nullable();
                $table->boolean('is_canonical')->default(false);
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();

                $table->index('code_symbol_id');
            });
        }

        if (! Schema::hasTable('concept_definition_cluster')) {
            Schema::create('concept_definition_cluster', function (Blueprint $table) {
                $table->id();
                $table->foreignId('concept_id')->constrained()->cascadeOnDelete();
                $table->foreignId('definition_cluster_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();

                $table->unique(['concept_id', 'definition_cluster_id'], 'concept_def_cluster_unique');
                $table->index('definition_cluster_id');
            });
        }

        if (! Schema::hasTable('concept_related')) {
            Schema::create('concept_related', function (Blueprint $table) {
                $table->id();
                $table->foreignId('concept_id')->constrained()->cascadeOnDelete();
                $table->foreignId('related_concept_id')->constrained('concepts')->cascadeOnDelete();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();

                $table->unique(['concept_id', 'related_concept_id']);
            });
        }

        if (! Schema::hasTable('citations')) {
            Schema::create('citations', function (Blueprint $table) {
                $table->id();
                $table->morphs('citable'); // concept|definition_statement|...
                $table->foreignId('research_source_id')->constrained()->cascadeOnDelete();
                $table->unsignedBigInteger('quote_id')->nullable(); // no quotes table on mary.win
                $table->string('role', 16)->default('attributes'); // defines|attributes|supports|dissents|introduces|illustrates
                $table->string('locator')->nullable();
                $table->text('note')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();

                $table->index('research_source_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('citations');
        Schema::dropIfExists('concept_related');
        Schema::dropIfExists('concept_definition_cluster');
        Schema::dropIfExists('definition_statements');
        Schema::dropIfExists('definition_clusters');
        Schema::dropIfExists('concepts');
    }
};
