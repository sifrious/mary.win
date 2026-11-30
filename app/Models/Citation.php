<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * Links a knowledge entity (today: a definition statement) to the source it
 * rests on. The bibliography page is the list of cited sources.
 */
class Citation extends Model
{
    public const ROLE_DEFINES = 'defines';

    protected $fillable = [
        'citable_type', 'citable_id', 'research_source_id', 'quote_id', 'role', 'locator', 'note', 'position',
    ];

    /**
     * @return MorphTo<Model, $this>
     */
    public function citable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return BelongsTo<ResearchSource, $this>
     */
    public function source(): BelongsTo
    {
        return $this->belongsTo(ResearchSource::class, 'research_source_id');
    }
}
