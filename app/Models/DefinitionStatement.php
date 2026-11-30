<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\HtmlString;

/**
 * One authored gloss. `role` says which part of a full definition it is;
 * `tags` say which programming language or ecosystem it is written about.
 */
class DefinitionStatement extends Model
{
    public const ROLE_DEFINITION = 'definition';

    /** The six fields of a full definition, in reading order. */
    public const FULL_ROLES = ['kind', 'parts', 'behavior', 'boundary', 'instance', 'analogue'];

    protected $fillable = [
        'definition_cluster_id', 'role', 'part_of_speech', 'body', 'tags', 'origin', 'research_source_id',
        'code_symbol_id', 'syntax', 'is_canonical', 'position',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'syntax' => 'array',
            'is_canonical' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<DefinitionCluster, $this>
     */
    public function cluster(): BelongsTo
    {
        return $this->belongsTo(DefinitionCluster::class, 'definition_cluster_id');
    }

    /**
     * @return MorphMany<Citation, $this>
     */
    public function citations(): MorphMany
    {
        return $this->morphMany(Citation::class, 'citable')->orderBy('position');
    }

    /**
     * The body escaped, with `backticked` spans as <code>.
     */
    public function html(): HtmlString
    {
        return new HtmlString((string) preg_replace('/`([^`]+)`/', '<code>$1</code>', e($this->body)));
    }
}
