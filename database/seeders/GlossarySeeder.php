<?php

namespace Database\Seeders;

use App\Models\Citation;
use App\Models\Concept;
use App\Models\DefinitionCluster;
use App\Models\DefinitionStatement;
use App\Models\ResearchSource;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * The central glossary, loaded from database/data/glossary.json. That file is
 * built from the course glossaries by rustvibes/site-pages/bin/build_glossary_data.py;
 * edit the course files and rebuild rather than editing rows.
 *
 * Idempotent: sources upsert on the synthetic `vault_path` (`glossary/<key>`),
 * concepts and clusters upsert on slug, and each cluster's statements and
 * their citations are replaced with the file's.
 */
class GlossarySeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/glossary.json');

        if (! is_file($path)) {
            $this->command?->warn("glossary.json missing at {$path} — skipping.");

            return;
        }

        $data = json_decode((string) file_get_contents($path), true);

        if (! is_array($data) || ! isset($data['terms'], $data['sources'])) {
            $this->command?->warn('glossary.json is not a central-glossary file — skipping.');

            return;
        }

        DB::transaction(function () use ($data) {
            /** @var array<string, int> $sourceIds */
            $sourceIds = [];

            foreach ($data['sources'] as $source) {
                $sourceIds[$source['key']] = ResearchSource::updateOrCreate(
                    ['vault_path' => 'glossary/'.$source['key']],
                    [
                        'title' => $source['title'],
                        'url' => $source['url'] ?? null,
                        'type' => $source['type'] ?? ResearchSource::TYPE_DOC,
                    ],
                )->id;
            }

            /** @var array<string, Concept> $concepts */
            $concepts = [];

            foreach ($data['terms'] as $position => $term) {
                $concept = Concept::updateOrCreate(
                    ['slug' => $term['slug']],
                    [
                        'term' => $term['term'],
                        'category' => 'domain-term',
                        'summary' => $term['summary'] ?? null,
                        'position' => $position,
                    ],
                );

                $cluster = DefinitionCluster::updateOrCreate(
                    ['slug' => $term['slug']],
                    ['headword' => $term['term']],
                );

                $concept->clusters()->syncWithoutDetaching([$cluster->id => ['position' => 0]]);

                $old = $cluster->statements()->pluck('id');
                Citation::query()
                    ->where('citable_type', (new DefinitionStatement)->getMorphClass())
                    ->whereIn('citable_id', $old)
                    ->delete();
                DefinitionStatement::query()->whereIn('id', $old)->delete();

                foreach ($term['statements'] as $index => $row) {
                    $statement = $cluster->statements()->create([
                        'role' => $row['role'],
                        'body' => $row['body'],
                        'tags' => $row['tags'] ?? [],
                        'origin' => $term['origins'][0] ?? null,
                        'is_canonical' => $row['role'] === DefinitionStatement::ROLE_DEFINITION,
                        'position' => $index,
                    ]);

                    foreach ($row['sources'] ?? [] as $citePosition => $cite) {
                        if (! isset($sourceIds[$cite['key']])) {
                            continue;
                        }

                        $statement->citations()->create([
                            'research_source_id' => $sourceIds[$cite['key']],
                            'role' => Citation::ROLE_DEFINES,
                            'locator' => $cite['locator'] ?? null,
                            'position' => $citePosition,
                        ]);
                    }
                }

                $concepts[$term['slug']] = $concept;
            }

            foreach ($data['terms'] as $term) {
                $related = [];

                foreach ($term['see_also'] ?? [] as $position => $slug) {
                    if (isset($concepts[$slug])) {
                        $related[$concepts[$slug]->id] = ['position' => $position];
                    }
                }

                $concepts[$term['slug']]->related()->sync($related);
            }
        });
    }
}
