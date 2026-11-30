<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;

/**
 * A term of art in the central glossary. Its definitions live on the
 * definition clusters it is attached to.
 */
class Concept extends Model
{
    protected $fillable = [
        'slug', 'term', 'category', 'epistemic_label', 'summary', 'topic_id', 'coined_by_person_id', 'position',
    ];

    /**
     * @return BelongsToMany<DefinitionCluster, $this>
     */
    public function clusters(): BelongsToMany
    {
        return $this->belongsToMany(DefinitionCluster::class, 'concept_definition_cluster')
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    /**
     * @return BelongsToMany<Concept, $this>
     */
    public function related(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'concept_related', 'concept_id', 'related_concept_id')
            ->withPivot('position')
            ->withTimestamps()
            ->orderByPivot('position');
    }

    /**
     * Every statement across this concept's clusters, in authored order.
     * Expects `clusters.statements` to be loaded.
     *
     * @return Collection<int, DefinitionStatement>
     */
    public function statements(): Collection
    {
        return $this->clusters->flatMap(fn (DefinitionCluster $cluster) => $cluster->statements)->values();
    }

    /**
     * The language tags of every statement, each once, in first-seen order.
     *
     * @return list<string>
     */
    public function tags(): array
    {
        return $this->statements()
            ->flatMap(fn (DefinitionStatement $statement) => $statement->tags ?? [])
            ->unique()
            ->values()
            ->all();
    }
}
