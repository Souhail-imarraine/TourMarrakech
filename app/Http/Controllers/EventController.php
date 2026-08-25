<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Events\Models\Event;
use App\Http\Controllers\Concerns\BuildsPageMetadata;
use App\Services\RelatedContentService;
use Illuminate\Contracts\View\View;

class EventController extends Controller
{
    use BuildsPageMetadata;

    public function index(): View
    {
        $events = Event::query()
            ->published()
            ->upcoming()
            ->with(['location'])
            ->paginate(12);

        $trail = $this->trail(['Events', null]);

        return view('pages.events.index', [
            'events' => $events,
            'seo' => $this->seo()->forPage(
                'Events & Festivals in Marrakech',
                'Festivals, exhibitions and cultural events happening in Marrakech, with dates, '
                    .'venues and ticket information.',
                route('events.index'),
            ),
            'schema' => $this->listingSchema($trail, $events->getCollection(), 'Events in Marrakech'),
            'breadcrumbs' => $trail,
        ]);
    }

    public function show(Event $event, RelatedContentService $related): View
    {
        abort_unless($event->isPublished(), 404);

        $event->load(['location', 'categories.parent', 'faqs', 'seo']);

        $trail = $this->trail(
            ['Events', route('events.index')],
            [$event->translatedTitle(), null],
        );

        return view('pages.events.show', [
            'event' => $event,
            'related' => $related->for($event),
            'seo' => $this->metaFor($event),
            'schema' => $this->pageSchema($trail, $event),
            'breadcrumbs' => $trail,
        ]);
    }
}
