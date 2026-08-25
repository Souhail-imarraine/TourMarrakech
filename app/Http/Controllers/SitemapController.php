<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Catalog\Models\Location;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Itineraries\Models\Itinerary;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Shared\Models\ContentModel;
use App\Domain\Tours\Models\Tour;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Sitemap index plus per-type children (master prompt §33).
 *
 * Only URLs that are published *and* indexable are emitted. A page marked noindex in its
 * SEO record must not appear here — telling Google to crawl a URL you are simultaneously
 * telling it to ignore is a contradiction that wastes crawl budget.
 */
class SitemapController extends Controller
{
    private const SECTIONS = [
        'activities' => Activity::class,
        'places' => Place::class,
        'tours' => Tour::class,
        'restaurants' => Restaurant::class,
        'accommodations' => Accommodation::class,
        'events' => Event::class,
        'blog' => Post::class,
        'itineraries' => Itinerary::class,
    ];

    public function index(): Response
    {
        $xml = Cache::remember('sitemap:index', 3600, function (): string {
            $entries = ['pages', ...array_keys(self::SECTIONS), 'images'];

            $body = '';

            foreach ($entries as $section) {
                $body .= '<sitemap><loc>'.e(route('sitemap.type', $section)).'</loc>'
                    .'<lastmod>'.now()->toAtomString().'</lastmod></sitemap>';
            }

            return '<?xml version="1.0" encoding="UTF-8"?>'
                .'<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
                .$body
                .'</sitemapindex>';
        });

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function type(string $type): Response
    {
        $xml = Cache::remember("sitemap:{$type}", 3600, fn (): string => $this->buildSection($type));

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            // Search results and the admin carry no indexable value.
            'Disallow: /search',
            'Disallow: /admin',
            '',
            'Sitemap: '.route('sitemap.index'),
        ];

        return response(implode("\n", $lines), 200, ['Content-Type' => 'text/plain']);
    }

    private function buildSection(string $type): string
    {
        if ($type === 'images') {
            return $this->buildImageSitemap();
        }

        $urls = $type === 'pages' ? $this->staticPages() : $this->contentUrls(self::SECTIONS[$type]);

        $body = '';

        foreach ($urls as $url) {
            $body .= '<url><loc>'.e($url['loc']).'</loc>';

            if (isset($url['lastmod'])) {
                $body .= '<lastmod>'.$url['lastmod'].'</lastmod>';
            }

            $body .= '<changefreq>'.($url['changefreq'] ?? 'weekly').'</changefreq>'
                .'<priority>'.($url['priority'] ?? '0.6').'</priority></url>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'
            .$body
            .'</urlset>';
    }

    /**
     * Image sitemap (master prompt §33).
     *
     * A separate namespace so Google Images can discover photographs that are otherwise
     * only reachable by rendering the page. Only images that actually exist on disk are
     * listed — a sitemap pointing at 404s costs crawl budget and trust.
     */
    private function buildImageSitemap(): string
    {
        $body = '';

        foreach (self::SECTIONS as $class) {
            $items = $class::query()
                ->published()
                ->whereNotNull('featured_image')
                ->whereDoesntHave('seo', fn ($q) => $q->where('allow_indexing', false))
                ->get();

            foreach ($items as $item) {
                if (! is_file(public_path((string) $item->featured_image))) {
                    continue;
                }

                $body .= '<url><loc>'.e($item->url()).'</loc>'
                    .'<image:image>'
                    .'<image:loc>'.e(asset($item->featured_image)).'</image:loc>'
                    .'<image:title>'.e($item->translatedTitle()).'</image:title>'
                    .'</image:image></url>';
            }
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" '
            .'xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'
            .$body
            .'</urlset>';
    }

    /** @return list<array{loc: string, lastmod?: string, changefreq?: string, priority?: string}> */
    private function staticPages(): array
    {
        $pages = [
            ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => route('activities.index'), 'priority' => '0.9'],
            ['loc' => route('tours.index'), 'priority' => '0.9'],
            ['loc' => route('tours.dayTrips'), 'priority' => '0.8'],
            ['loc' => route('places.index'), 'priority' => '0.9'],
            ['loc' => route('restaurants.index'), 'priority' => '0.8'],
            ['loc' => route('riads.index'), 'priority' => '0.8'],
            ['loc' => route('hotels.index'), 'priority' => '0.7'],
            ['loc' => route('events.index'), 'priority' => '0.6'],
            ['loc' => route('guide.index'), 'priority' => '0.9'],
            ['loc' => route('itineraries.index'), 'priority' => '0.9'],
            ['loc' => route('blog.index'), 'priority' => '0.8'],

            // Low priority but deliberately listed: these are the pages Google looks for
            // when judging whether a real, accountable business is behind the site.
            ['loc' => route('about'), 'priority' => '0.5', 'changefreq' => 'yearly'],
            ['loc' => route('contact'), 'priority' => '0.5', 'changefreq' => 'yearly'],
            ['loc' => route('privacy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => route('terms'), 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        foreach (array_keys(config('marrakech.audiences')) as $audience) {
            $pages[] = ['loc' => route('activities.audience', $audience), 'priority' => '0.7'];
        }

        foreach (Location::query()->active()->get() as $location) {
            $pages[] = ['loc' => $location->url(), 'priority' => '0.7'];
        }

        return $pages;
    }

    /**
     * @param  class-string<ContentModel>  $class
     * @return list<array{loc: string, lastmod?: string, changefreq?: string, priority?: string}>
     */
    private function contentUrls(string $class): array
    {
        return $class::query()
            ->published()
            ->with('seo')
            // Excludes anything an editor marked noindex.
            ->whereDoesntHave('seo', fn ($q) => $q->where('allow_indexing', false))
            ->get()
            ->map(static fn (ContentModel $model): array => [
                'loc' => $model->url(),
                'lastmod' => ($model->updated_at ?? $model->published_at)?->toAtomString(),
                'priority' => $model->is_featured ? '0.8' : '0.6',
            ])
            ->all();
    }
}
