<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One disambiguated sense of a headword. `language` is the human language of
 * the entry (BCP-47), not a programming language: that is a statement's tags.
 */
class DefinitionCluster extends Model
{
    protected $fillable = [
        'slug', 'headword', 'pronunciation', 'language', 'sense_gloss',
    ];

    /**
     * @return HasMany<DefinitionStatement, $this>
     */
    public function statements(): HasMany
    {
        return $this->hasMany(DefinitionStatement::class)->orderBy('position');
    }

    /**
     * @return BelongsToMany<Concept, $this>
     */
    public function concepts(): BelongsToMany
    {
        return $this->belongsToMany(Concept::class, 'concept_definition_cluster')->withTimestamps();
    }
}
