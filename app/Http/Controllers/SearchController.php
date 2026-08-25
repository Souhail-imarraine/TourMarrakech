<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Catalog\Models\Location;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\SearchService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class SearchController extends Controller
{
    use BuildsPageMetadata;

    public function __invoke(Request $request, SearchService $search): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'type' => ['nullable', 'string', 'in:activity,place,tour,restaurant,accommodation,event,post'],
            'location' => ['nullable', 'string', 'max:120'],
            'date' => ['nullable', 'date'],
            'audience' => ['nullable', 'string', 'in:families,couples,luxury,free'],
            'max_price' => ['nullable', 'integer', 'min:0', 'max:10000'],
        ]);

        $term = trim((string) ($validated['q'] ?? ''));

        $filters = [
            'location' => $validated['location'] ?? null,
            'date' => $validated['date'] ?? null,
            'audience' => $validated['audience'] ?? null,
            'max_price' => $validated['max_price'] ?? null,
        ];

        $results = $search->search(
            $term,
            isset($validated['type']) ? [$validated['type']] : [],
            $filters,
        );

        $heading = $term !== ''
            ? "Search results for “{$term}”"
            : 'Browse Marrakech';

        return view('pages.search', [
            'term' => $term,
            'type' => $validated['type'] ?? null,
            'filters' => $filters,
            'locations' => Location::query()
                ->active()
                ->whereIn('type', ['neighbourhood', 'destination'])
                ->orderBy('type')
                ->orderBy('position')
                ->get(),
            'results' => $results,
            // Facet counts come from the same result set rather than extra queries.
            'counts' => $results->groupBy(fn ($m): string => $m->contentType())->map->count(),
            'seo' => $this->seo()->forPage(
                $heading,
                'Search activities, places, tours, restaurants and guides across Marrakech.',
                route('search'),
            ),
            // Search result pages carry no unique content of their own and are a classic
            // source of index bloat, so they are explicitly excluded from indexing.
            'noindex' => true,
            'schema' => $this->pageSchema($this->trail(['Search', null])),
            'breadcrumbs' => $this->trail(['Search', null]),
        ]);
    }
}
