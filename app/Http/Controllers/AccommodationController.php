<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Lodging\Models\Accommodation;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\RelatedContentService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class AccommodationController extends Controller
{
    use BuildsPageMetadata;

    public function riads(): View
    {
        return $this->listing(
            Accommodation::query()->published()->riads(),
            heading: 'Best Riads in Marrakech',
            title: 'Best Riads in Marrakech: Where to Stay in the Medina',
            description: 'What a riad actually is, why it suits the Medina, and the ones worth booking — '
                .'with indicative nightly rates and what each is best for.',
            url: route('riads.index'),
            crumbLabel: 'Riads',
        );
    }

    public function hotels(): View
    {
        return $this->listing(
            Accommodation::query()->published()->hotels(),
            heading: 'Hotels in Marrakech',
            title: 'Best Hotels in Marrakech by Neighbourhood',
            description: 'Hotels in Marrakech across Gueliz, Hivernage and the Palmeraie, '
                .'with guidance on which neighbourhood suits which kind of trip.',
            url: route('hotels.index'),
            crumbLabel: 'Hotels',
        );
    }

    public function show(Accommodation $accommodation, RelatedContentService $related): View|RedirectResponse
    {
        abort_unless($accommodation->isPublished(), 404);

        // /riads/{slug} and /hotels/{slug} resolve the same model, so a riad reached
        // through the hotels path would be live at two URLs. Send anything arriving at
        // the wrong one to the canonical URL rather than serving duplicate content.
        if (url()->current() !== $accommodation->url()) {
            return redirect()->to($accommodation->url(), 301);
        }

        $accommodation->load(['location', 'categories.parent', 'faqs', 'seo']);

        $isRiad = $accommodation->kind === 'riad';

        $trail = $this->trail(
            $isRiad ? ['Riads', route('riads.index')] : ['Hotels', route('hotels.index')],
            [$accommodation->translatedTitle(), null],
        );

        return view('pages.accommodations.show', [
            'accommodation' => $accommodation,
            'related' => $related->for($accommodation),
            'seo' => $this->metaFor($accommodation),
            'schema' => $this->pageSchema($trail, $accommodation),
            'breadcrumbs' => $trail,
        ]);
    }

    private function listing(
        Builder $query,
        string $heading,
        string $title,
        string $description,
        string $url,
        string $crumbLabel,
    ): View {
        $accommodations = $query
            ->with(['location'])
            ->orderByDesc('is_featured')
            ->paginate(12);

        $trail = $this->trail([$crumbLabel, null]);

        return view('pages.accommodations.index', [
            'accommodations' => $accommodations,
            'heading' => $heading,
            'seo' => $this->seo()->forPage($title, $description, $url),
            'schema' => $this->listingSchema($trail, $accommodations->getCollection(), $heading),
            'breadcrumbs' => $trail,
        ]);
    }
}
