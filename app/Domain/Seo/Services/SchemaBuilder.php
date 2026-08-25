<?php

declare(strict_types=1);

namespace App\Domain\Seo\Services;

use App\Domain\Blog\Models\Post;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Shared\Models\ContentModel;
use App\Domain\Shared\Models\Faq;
use App\Domain\Shared\Support\Company;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Builds schema.org JSON-LD (master prompt §12).
 *
 * Two rules run through all of it. Nothing unverifiable is emitted — AggregateRating
 * only appears when verified reviews actually exist, because inventing it is both the
 * fabrication §12 forbids and a manual-action risk. And every node is pruned of nulls
 * before output, since half-empty structured data fails validation.
 */
class SchemaBuilder
{
    /**
     * The publisher node, referenced by @id from article and page graphs.
     *
     * Identity details come from Admin → Settings and every one of them is optional:
     * prune() drops anything blank, because an Organization claiming an address it does not
     * have is worse for trust than one that stays quiet about it.
     */
    public function organization(): array
    {
        $social = Company::socialUrls();
        $address = Company::postalAddress();

        return $this->prune([
            '@type' => 'Organization',
            '@id' => url('/#organization'),
            'name' => config('marrakech.brand.name'),
            'legalName' => Company::legalName(),
            'url' => url('/'),
            'description' => config('marrakech.brand.description'),
            'logo' => asset(config('marrakech.brand.logo')),
            'email' => Company::email(),
            'telephone' => Company::phone(),
            'address' => $address !== [] ? ['@type' => 'PostalAddress', ...$address] : null,
            'sameAs' => $social !== [] ? $social : null,
            'contactPoint' => Company::isContactable() ? $this->prune([
                '@type' => 'ContactPoint',
                'contactType' => 'customer support',
                'email' => Company::email(),
                'telephone' => Company::phone(),
                'url' => route('contact'),
                'availableLanguage' => array_values(array_map(
                    fn (string $l): string => config("marrakech.locales.names.{$l}", $l),
                    (array) config('marrakech.locales.enabled'),
                )),
            ]) : null,
        ]);
    }

    public function website(): array
    {
        return $this->prune([
            '@type' => 'WebSite',
            '@id' => url('/#website'),
            'url' => url('/'),
            'name' => config('marrakech.brand.name'),
            'publisher' => ['@id' => url('/#organization')],
            'inLanguage' => app()->getLocale(),
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => [
                    '@type' => 'EntryPoint',
                    'urlTemplate' => route('search').'?q={search_term_string}',
                ],
                'query-input' => 'required name=search_term_string',
            ],
        ]);
    }

    /** @param  list<array{name: string, url: string|null}>  $trail */
    public function breadcrumbs(array $trail): ?array
    {
        if (count($trail) < 2) {
            return null;
        }

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_values(array_map(
                static fn (array $crumb, int $index): array => array_filter([
                    '@type' => 'ListItem',
                    'position' => $index + 1,
                    'name' => $crumb['name'],
                    'item' => $crumb['url'] ?? null,
                ], static fn ($v) => $v !== null),
                $trail,
                array_keys($trail),
            )),
        ];
    }

    public function forModel(Model $model): array
    {
        return match (true) {
            $model instanceof Post => $this->article($model),
            $model instanceof Event => $this->event($model),
            $model instanceof Restaurant => $this->restaurant($model),
            $model instanceof Accommodation => $this->lodging($model),
            $model instanceof ContentModel => $this->attraction($model),
            default => [],
        };
    }

    private function article(Post $post): array
    {
        return $this->prune([
            '@type' => $post->seo?->schema_type ?: 'BlogPosting',
            'headline' => $post->translatedTitle(),
            'description' => $this->text($post, 'excerpt'),
            'image' => $post->featuredImageUrl('large'),
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => ($post->content_updated_at ?? $post->updated_at)?->toAtomString(),
            'author' => $post->author ? [
                '@type' => 'Person',
                'name' => $post->author->name,
            ] : ['@id' => url('/#organization')],
            'publisher' => ['@id' => url('/#organization')],
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $post->url()],
            'inLanguage' => app()->getLocale(),
            'wordCount' => $post->reading_minutes ? $post->reading_minutes * 200 : null,
        ]);
    }

    private function attraction(ContentModel $model): array
    {
        return $this->prune(array_merge([
            '@type' => $model->seo?->schema_type ?: $model->defaultSchemaType(),
            'name' => $model->translatedTitle(),
            'description' => $this->text($model, 'short_description') ?? $this->text($model, 'description'),
            'image' => $model->featuredImageUrl('large'),
            'url' => $model->url(),
            'address' => $this->address($model),
            'geo' => $this->geo($model),
            'touristType' => $this->audiences($model),
        ], $this->offers($model), $this->aggregateRating($model)));
    }

    private function restaurant(Restaurant $restaurant): array
    {
        return $this->prune(array_merge([
            '@type' => $restaurant->seo?->schema_type ?: 'Restaurant',
            'name' => $restaurant->translatedTitle(),
            'description' => $this->text($restaurant, 'short_description'),
            'image' => $restaurant->featuredImageUrl('large'),
            'url' => $restaurant->url(),
            'address' => $this->address($restaurant),
            'geo' => $this->geo($restaurant),
            'telephone' => $restaurant->phone,
            'servesCuisine' => $restaurant->cuisines ?: null,
            'priceRange' => $restaurant->priceRangeSymbol(),
            'acceptsReservations' => $restaurant->accepts_reservations,
        ], $this->aggregateRating($restaurant)));
    }

    private function lodging(Accommodation $accommodation): array
    {
        return $this->prune(array_merge([
            '@type' => $accommodation->seo?->schema_type ?: $accommodation->defaultSchemaType(),
            'name' => $accommodation->translatedTitle(),
            'description' => $this->text($accommodation, 'short_description'),
            'image' => $accommodation->featuredImageUrl('large'),
            'url' => $accommodation->url(),
            'address' => $this->address($accommodation),
            'geo' => $this->geo($accommodation),
            'telephone' => $accommodation->phone,
            'amenityFeature' => $accommodation->amenities
                ? array_map(
                    static fn (string $a): array => ['@type' => 'LocationFeatureSpecification', 'name' => $a],
                    $accommodation->amenities
                )
                : null,
            'starRating' => $accommodation->star_rating
                ? ['@type' => 'Rating', 'ratingValue' => $accommodation->star_rating]
                : null,
            'checkinTime' => $accommodation->check_in_from,
            'checkoutTime' => $accommodation->check_out_until,
        ], $this->aggregateRating($accommodation)));
    }

    private function event(Event $event): array
    {
        return $this->prune(array_merge([
            '@type' => 'Event',
            'name' => $event->translatedTitle(),
            'description' => $this->text($event, 'short_description'),
            'image' => $event->featuredImageUrl('large'),
            'url' => $event->url(),
            'startDate' => $event->starts_at?->toAtomString(),
            'endDate' => $event->ends_at?->toAtomString(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => $event->venue ? $this->prune([
                '@type' => 'Place',
                'name' => $event->venue,
                'address' => $this->address($event),
                'geo' => $this->geo($event),
            ]) : null,
            'organizer' => $event->organizer
                ? ['@type' => 'Organization', 'name' => $event->organizer]
                : null,
        ], $this->offers($event)));
    }

    /** @param Collection<int, Faq> $faqs */
    public function faqPage(Collection $faqs): ?array
    {
        if ($faqs->isEmpty()) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(static fn ($faq): array => [
                '@type' => 'Question',
                'name' => strip_tags((string) $faq->question),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags((string) $faq->answer),
                ],
            ])->values()->all(),
        ];
    }

    /** @param Collection<int, ContentModel> $items */
    public function itemList(Collection $items, string $name): ?array
    {
        if ($items->isEmpty()) {
            return null;
        }

        return [
            '@type' => 'ItemList',
            'name' => $name,
            'numberOfItems' => $items->count(),
            'itemListElement' => $items->values()->map(static fn (ContentModel $item, int $i): array => [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'url' => $item->url(),
                'name' => $item->translatedTitle(),
            ])->all(),
        ];
    }

    /** Wraps nodes into a single @graph document, which keeps cross-references valid. */
    public function graph(array $nodes): array
    {
        $nodes = array_values(array_filter($nodes, static fn ($node) => is_array($node) && $node !== []));

        return ['@context' => 'https://schema.org', '@graph' => $nodes];
    }

    private function offers(Model $model): array
    {
        $price = $model->price_from ?? null;

        if ($price === null) {
            return [];
        }

        return ['offers' => [
            '@type' => 'Offer',
            'price' => (string) $price,
            'priceCurrency' => $model->currency ?? 'EUR',
            'availability' => 'https://schema.org/InStock',
            'url' => $model->booking_url ?: $model->url(),
        ]];
    }

    /**
     * Emitted only from reviews that a human marked verified. An unverified pile of
     * imported ratings is not evidence, and marking it up as if it were is the exact
     * failure mode §12 rules out.
     */
    private function aggregateRating(ContentModel $model): array
    {
        $verified = $model->reviews()->where('is_verified', true);
        $count = (clone $verified)->count();

        if ($count === 0) {
            return [];
        }

        return ['aggregateRating' => [
            '@type' => 'AggregateRating',
            'ratingValue' => round((float) (clone $verified)->avg('rating'), 1),
            'reviewCount' => $count,
            'bestRating' => 5,
            'worstRating' => 1,
        ]];
    }

    private function address(Model $model): ?array
    {
        if (! $model->address && ! $model->location) {
            return null;
        }

        return $this->prune([
            '@type' => 'PostalAddress',
            'streetAddress' => $model->address,
            'addressLocality' => $model->location?->getTranslation('name', 'en', true)
                ?? config('marrakech.city.name'),
            'addressRegion' => config('marrakech.city.region'),
            'addressCountry' => config('marrakech.city.country'),
        ]);
    }

    private function geo(Model $model): ?array
    {
        if ($model->latitude === null || $model->longitude === null) {
            return null;
        }

        return [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $model->latitude,
            'longitude' => (float) $model->longitude,
        ];
    }

    private function audiences(Model $model): ?array
    {
        $audiences = array_keys(array_filter([
            'Families' => (bool) ($model->is_family_friendly ?? false),
            'Couples' => (bool) ($model->is_romantic ?? false),
            'Luxury travellers' => (bool) ($model->is_luxury ?? false),
        ]));

        return $audiences !== [] ? $audiences : null;
    }

    private function text(Model $model, string $attribute): ?string
    {
        $value = $model->getAttribute($attribute);

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return trim(strip_tags($value));
    }

    /** Recursively drops nulls and empty arrays so no hollow nodes reach the output. */
    private function prune(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = $this->prune($value);
                $data[$key] = $value;
            }

            if ($value === null || $value === '' || $value === []) {
                unset($data[$key]);
            }
        }

        return $data;
    }
}
