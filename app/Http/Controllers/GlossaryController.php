<?php

namespace App\Http\Controllers;

use App\Models\Concept;
use App\Models\DefinitionStatement;
use App\Models\ResearchSource;
use Illuminate\Contracts\View\View;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The central glossary and the bibliography its definitions cite.
 *
 * Both pages render an empty state rather than an error when the glossary
 * tables are missing or unseeded, so a deploy that has not migrated yet does
 * not take the pages down.
 */
class GlossaryController extends Controller
{
    public function index(Request $request): View
    {
        try {
            $all = Concept::query()
                ->with(['clusters.statements.citations.source', 'related'])
                ->orderByRaw('lower(term)')
                ->get();
        } catch (QueryException) {
            $all = new Collection;
        }

        $tagCounts = $all
            ->flatMap(fn (Concept $concept) => $concept->tags())
            ->countBy()
            ->sortDesc();

        $tag = $request->query('tag');
        $tag = is_string($tag) && $tagCounts->has($tag) ? $tag : null;

        $concepts = $tag === null
            ? $all
            : $all->filter(fn (Concept $concept) => in_array($tag, $concept->tags(), true))->values();

        return view('glossary.index', [
            'concepts' => $concepts,
            'total' => $all->count(),
            'tag' => $tag,
            'tagCounts' => $tagCounts,
            'definitionRole' => DefinitionStatement::ROLE_DEFINITION,
        ]);
    }

    public function bibliography(): View
    {
        try {
            $sources = ResearchSource::query()
                ->whereHas('citations')
                ->with(['citations.citable.cluster.concepts'])
                ->orderByRaw('lower(title)')
                ->get();
        } catch (QueryException) {
            $sources = new Collection;
        }

        return view('glossary.bibliography', ['sources' => $sources]);
    }
}
