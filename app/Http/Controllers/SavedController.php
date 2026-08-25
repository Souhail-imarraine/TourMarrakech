<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Shared\Models\ContentModel;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Saved items (master prompt §30).
 *
 * Favourites live in the visitor's localStorage — no account required, which is the point
 * for a travel site people use once. The page therefore renders empty and asks the browser
 * for its keys, then this controller returns the *same Blade cards* used everywhere else
 * as an HTML fragment. Rendering them server-side keeps one card implementation rather
 * than a second one written in JavaScript that would inevitably drift.
 */
class SavedController extends Controller
{
    use BuildsPageMetadata;

    private const MAX_ITEMS = 60;

    public function index(): View
    {
        $trail = $this->trail(['Saved', null]);

        return view('pages.saved', [
            'seo' => $this->seo()->forPage(
                'Your saved places',
                'The activities, places and guides you have saved for your trip to Marrakech.',
                route('saved'),
            ),
            // A personal, empty-by-default page has nothing to index.
            'noindex' => true,
            'schema' => $this->pageSchema($trail),
            'breadcrumbs' => $trail,
        ]);
    }

    /** Resolves "activity:12,place:4" into rendered cards. */
    public function items(Request $request): View
    {
        $validated = $request->validate([
            'keys' => ['nullable', 'string', 'max:2000'],
        ]);

        $items = $this->resolve($validated['keys'] ?? '');

        return view('partials.saved-items', ['items' => $items]);
    }

    /** @return Collection<int, ContentModel> */
    private function resolve(string $keys): Collection
    {
        $byType = [];

        foreach (array_filter(explode(',', $keys)) as $key) {
            [$type, $id] = array_pad(explode(':', trim($key), 2), 2, null);

            if ($type === null || ! ctype_digit((string) $id)) {
                continue;
            }

            $byType[$type][] = (int) $id;
        }

        $resolved = collect();

        foreach ($byType as $type => $ids) {
            $class = Relation::getMorphedModel($type);

            if ($class === null || ! is_subclass_of($class, ContentModel::class)) {
                continue;
            }

            $probe = new $class;

            $resolved = $resolved->concat(
                $class::query()
                    ->published()
                    ->whereKey(array_slice($ids, 0, self::MAX_ITEMS))
                    ->with([...$probe->cardRelations(), 'categories.parent'])
                    ->get()
            );
        }

        return $resolved->take(self::MAX_ITEMS);
    }
}
