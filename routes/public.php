<?php

declare(strict_types=1);

use App\Http\Controllers\AboutController;
use App\Http\Controllers\AccommodationController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\BookingPaymentController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ItineraryController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PlaceController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\SavedController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TourController;
use Illuminate\Support\Facades\Route;

/*
 * Public routes, registered once per enabled locale by routes/web.php.
 * Nothing here hardcodes a language segment.
 */

Route::get('/', HomeController::class)->name('home');

/*
 * Things to do — the activities pillar and its audience landing pages (§11).
 * The audience segment is constrained to the configured set so the router cannot
 * generate unlimited thin URLs.
 */
Route::get('/things-to-do', [ActivityController::class, 'index'])->name('activities.index');
Route::get('/things-to-do/{audience}', [ActivityController::class, 'audience'])
    ->whereIn('audience', array_keys(config('marrakech.audiences')))
    ->name('activities.audience');

Route::get('/activities/category/{category:slug}', [ActivityController::class, 'category'])
    ->name('activities.category');
Route::get('/activities/{activity:slug}', [ActivityController::class, 'show'])->name('activities.show');

// Tours and excursions
Route::get('/tours', [TourController::class, 'index'])->name('tours.index');
Route::get('/day-trips', [TourController::class, 'dayTrips'])->name('tours.dayTrips');
Route::get('/tours/category/{category:slug}', [TourController::class, 'category'])->name('tours.category');
Route::get('/tours/{tour:slug}', [TourController::class, 'show'])->name('tours.show');

// Attractions
Route::get('/places', [PlaceController::class, 'index'])->name('places.index');
Route::get('/places/{place:slug}', [PlaceController::class, 'show'])->name('places.show');

// Food
Route::get('/restaurants', [RestaurantController::class, 'index'])->name('restaurants.index');
Route::get('/restaurants/{restaurant:slug}', [RestaurantController::class, 'show'])->name('restaurants.show');

/*
 * Riads and hotels read one model but keep separate URL spaces, because "riad
 * Marrakech" and "hotel Marrakech" are distinct searches with distinct intent.
 */
Route::get('/riads', [AccommodationController::class, 'riads'])->name('riads.index');
Route::get('/riads/{accommodation:slug}', [AccommodationController::class, 'show'])->name('riads.show');
Route::get('/hotels', [AccommodationController::class, 'hotels'])->name('hotels.index');
Route::get('/hotels/{accommodation:slug}', [AccommodationController::class, 'show'])->name('hotels.show');

// Events
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');

/*
 * Itineraries (§7). High-intent pages — "3 days in Marrakech" is searched by people who
 * have already booked — so each is a real editorial page, not a generated permutation.
 */
Route::get('/itineraries', [ItineraryController::class, 'index'])->name('itineraries.index');
Route::get('/itineraries/{itinerary:slug}', [ItineraryController::class, 'show'])->name('itineraries.show');

// Neighbourhood and destination guides (§42)
Route::get('/marrakech/{location:slug}', LocationController::class)->name('locations.show');

/*
 * Blog and travel guide. The guide hub lists the pillar articles; category and article
 * routes sit under /blog/{category}/{slug} per §9.
 */
Route::get('/travel-guide', [BlogController::class, 'guide'])->name('guide.index');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{category:slug}', [BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/{category:slug}/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

Route::get('/search', SearchController::class)->name('search');

/*
 * Interactive map (§8). Filter state lives in the URL so a filtered view is shareable;
 * the point feed is a separate cached endpoint so the page HTML stays small.
 */
Route::get('/map', [MapController::class, 'index'])->name('map');
Route::get('/map/points', [MapController::class, 'points'])->name('map.points');

/*
 * Saved items (§30). Guest favourites live in the browser; the page asks the server to
 * render them so saved cards are identical to cards everywhere else.
 */
Route::get('/saved', [SavedController::class, 'index'])->name('saved');
Route::get('/saved/items', [SavedController::class, 'items'])->name('saved.items');

/*
 * Visitor reviews (§12). Submissions are stored unpublished and unverified, so they
 * cannot move a rating until an editor checks them.
 */
Route::post('/reviews/{type}/{slug}', [ReviewController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('reviews.store');

/*
 * Enquiries (§17). Nothing is reserved or charged here — a lead is a question, and it
 * becomes a booking only once staff confirm availability.
 */
Route::post('/enquire/{type}/{slug}', [LeadController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('leads.store');

/*
 * Visitor accounts (§30). Separate from the Filament admin login — these accounts get no
 * panel access, because canAccessPanel() gates on staff roles.
 */
Route::middleware('guest')->group(function (): void {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,10');

    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

/*
 * Email verification (§23). Offered, not enforced — see EmailVerificationController for
 * why saving a shortlist is not gated behind an inbox round-trip.
 */
Route::middleware('auth')->group(function (): void {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware('signed')
        ->name('verification.verify');
    Route::post('/email/verify/resend', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

/*
 * Server-side favourites. The browser keeps writing to localStorage either way, so the
 * UI never has to branch on whether somebody is signed in.
 */
Route::middleware('auth')->group(function (): void {
    Route::post('/favourites/toggle', [FavoriteController::class, 'toggle'])->name('favourites.toggle');
    Route::get('/favourites', [FavoriteController::class, 'index'])->name('favourites.index');
    Route::post('/favourites/sync', [FavoriteController::class, 'sync'])->name('favourites.sync');
});

/*
 * Booking payment (§17). The reference is the only credential — random and scoped to one
 * booking — so a traveller does not need an account just to pay.
 *
 * Gated on the bookings switch in Admin → Settings: until the site has the traffic and the
 * partners to service bookings, enquiries carry the demand instead and these 404.
 */
Route::middleware('bookings.enabled')->group(function () {
    Route::get('/booking/{reference}', [BookingPaymentController::class, 'show'])->name('bookings.confirmation');
    Route::post('/booking/{reference}/pay', [BookingPaymentController::class, 'checkout'])
        ->middleware('throttle:10,1')
        ->name('bookings.checkout');
});

/*
 * Trust pages (§31).
 *
 * Google's quality guidelines look for these by name, and the privacy notice is a legal
 * requirement the moment a newsletter or enquiry form collects an address.
 */
Route::get('/about', AboutController::class)->name('about');
Route::get('/contact', [ContactController::class, 'show'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('contact.store');
Route::get('/privacy', [LegalController::class, 'privacy'])->name('privacy');
Route::get('/terms', [LegalController::class, 'terms'])->name('terms');

// Newsletter double opt-in (§31)
Route::post('/newsletter', [NewsletterController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('newsletter.subscribe');
Route::get('/newsletter/confirm/{token}', [NewsletterController::class, 'confirm'])
    ->name('newsletter.confirm');

// Sitemaps (§33)
Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('/sitemaps/{type}.xml', [SitemapController::class, 'type'])
    ->whereIn('type', ['pages', 'activities', 'places', 'tours', 'restaurants', 'accommodations', 'events', 'blog', 'itineraries', 'images'])
    ->name('sitemap.type');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
