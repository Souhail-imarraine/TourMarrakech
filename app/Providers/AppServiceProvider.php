<?php

namespace App\Providers;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\Lead;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Itineraries\Models\Itinerary;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Partners\Models\Partner;
use App\Domain\Places\Models\Place;
use App\Domain\Seo\Models\KeywordTarget;
use App\Domain\Tours\Models\Tour;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerMorphMap();

        // Surfaces lazy-loading as an exception in development instead of letting N+1
        // queries reach production unnoticed (master prompt §20).
        Model::preventLazyLoading(! $this->app->isProduction());

        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }

    /**
     * Stable morph keys for the polymorphic tables (seo_metadata, faqs, reviews,
     * content_links, categorizables).
     *
     * Without this the fully-qualified class name is written into every row, so moving
     * a model between namespaces would silently orphan its SEO record and internal
     * links. The keys double as the public content-type identifiers used in search
     * filters and the API.
     */
    private function registerMorphMap(): void
    {
        Relation::enforceMorphMap([
            'activity' => Activity::class,
            'place' => Place::class,
            'tour' => Tour::class,
            'restaurant' => Restaurant::class,
            'accommodation' => Accommodation::class,
            'event' => Event::class,
            'post' => Post::class,
            'itinerary' => Itinerary::class,
            'category' => Category::class,
            'location' => Location::class,
            'lead' => Lead::class,
            'booking' => Booking::class,
            'partner' => Partner::class,
            'keyword' => KeywordTarget::class,
            // Required because enforceMorphMap() covers every morph relation in the app,
            // including the role pivot spatie/laravel-permission puts on users.
            'user' => User::class,
        ]);
    }
}
