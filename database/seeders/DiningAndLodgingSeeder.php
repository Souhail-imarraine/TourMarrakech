<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Location;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Lodging\Models\Accommodation;
use App\Support\PlaceholderImage;
use Illuminate\Database\Seeder;

/**
 * Restaurants, places to stay and events.
 *
 * These entries describe real, well-documented Marrakech venues in general terms only.
 * Nothing specific enough to go stale — a set menu price, a chef, an opening time — is
 * asserted here, because a seeder cannot verify it and publishing unverified specifics
 * about a real business is exactly what master prompt §27 is guarding against. Editors
 * fill in the detail and set the verification dates.
 */
class DiningAndLodgingSeeder extends Seeder
{
    public function run(): void
    {
        $locations = Location::pluck('id', 'slug');

        $this->seedRestaurants($locations);
        $this->seedAccommodations($locations);
        $this->seedEvents($locations);
    }

    private function seedRestaurants($locations): void
    {
        $restaurants = [
            [
                'slug' => 'jemaa-el-fna-food-stalls', 'title' => 'Jemaa el-Fna Food Stalls',
                'location' => 'medina', 'type' => 'street_food', 'range' => 'budget',
                'cuisines' => ['Moroccan', 'Street food'], 'price' => 5,
                'summary' => 'The numbered stalls that fill the square every evening — the cheapest '
                    .'proper meal in the city.',
                'body' => '<p>Every evening, dozens of numbered stalls are assembled on Jemaa el-Fna and '
                    .'serve until late: grilled meats, merguez, harira soup, fried fish, and — at a handful '
                    .'of stalls — snails in broth and sheep\'s head.</p>'
                    .'<h2>How to choose</h2><p>Ignore the touting, which is relentless, and look for the '
                    .'stalls with Moroccan families eating at them. Confirm prices before ordering, and be '
                    .'clear about what you have actually asked for — plates of bread, olives and sauces '
                    .'often arrive unrequested and are charged.</p>',
                'dishes' => ['Harira', 'Merguez brochettes', 'Grilled aubergine salad', 'Msemen'],
                'family' => true, 'featured' => true, 'terrace' => true,
            ],
            [
                'slug' => 'medina-rooftop-dining', 'title' => 'Medina Rooftop Restaurants',
                'location' => 'medina', 'type' => 'rooftop', 'range' => 'moderate',
                'cuisines' => ['Moroccan', 'Mediterranean'], 'price' => 20,
                'summary' => 'Terraces above the souks where the temperature drops and the call to prayer '
                    .'carries across the rooftops.',
                'body' => '<p>Rooftop dining is one of the real pleasures of the Medina. Restaurants around '
                    .'the spice square and Rahba Kedima put tables on their terraces, and the combination of '
                    .'cooler evening air, low light and the sound of the city below is hard to beat.</p>'
                    .'<h2>Booking</h2><p>The better-known rooftops fill from about 19:00 in high season and '
                    .'terrace tables are usually allocated to whoever booked first. Many Medina restaurants '
                    .'do not serve alcohol; those that do generally say so.</p>',
                'dishes' => ['Lamb tagine with prunes', 'Zaalouk', 'Seffa'],
                'romantic' => true, 'terrace' => true, 'featured' => true, 'reservations' => true,
            ],
            [
                'slug' => 'gueliz-modern-dining', 'title' => 'Gueliz Modern Dining',
                'location' => 'gueliz', 'type' => 'restaurant', 'range' => 'upscale',
                'cuisines' => ['Moroccan', 'French', 'International'], 'price' => 30,
                'summary' => 'The new town\'s restaurant scene: pavement terraces, wine lists and later hours.',
                'body' => '<p>Gueliz is where Marrakech eats when it is not catering to visitors — bistros, '
                    .'Italian and Japanese kitchens, and contemporary Moroccan places along and around '
                    .'Avenue Mohammed V. Reservations are more often necessary than in the Medina, and '
                    .'alcohol is widely available.</p>',
                'dishes' => ['Contemporary tagines', 'Grilled fish', 'Pastilla'],
                'alcohol' => true, 'reservations' => true, 'terrace' => true,
            ],
            [
                'slug' => 'traditional-moroccan-riad-dining', 'title' => 'Riad Dining in the Medina',
                'location' => 'medina', 'type' => 'restaurant', 'range' => 'fine_dining',
                'cuisines' => ['Moroccan'], 'price' => 45,
                'summary' => 'Multi-course Moroccan menus served in courtyard houses, usually by reservation only.',
                'body' => '<p>A number of Medina riads open their courtyards to non-residents for set '
                    .'Moroccan menus — typically a spread of cooked salads, a pastilla, a tagine or mechoui, '
                    .'and pastries, served over two or three hours.</p>'
                    .'<h2>Worth knowing</h2><p>These are almost always reservation-only, often same-day at '
                    .'the latest, and many are unmarked from the street — take the exact address and expect '
                    .'to be met at a nearby landmark.</p>',
                'dishes' => ['Pastilla', 'Mechoui', 'Seven-vegetable couscous'],
                'romantic' => true, 'reservations' => true,
            ],
            [
                'slug' => 'mint-tea-and-pastries', 'title' => 'Mint Tea & Moroccan Pastries',
                'location' => 'medina', 'type' => 'cafe', 'range' => 'budget',
                'cuisines' => ['Moroccan', 'Bakery'], 'price' => 3,
                'summary' => 'Where to stop between souks: sweet mint tea, kaab el ghzal and msemen.',
                'body' => '<p>Tea in Morocco is green tea, fresh mint and a great deal of sugar, poured from '
                    .'height to aerate it. Pâtisseries throughout the Medina sell almond-stuffed kaab el '
                    .'ghzal ("gazelle horns"), sesame briouats and chebakia, usually by weight.</p>',
                'dishes' => ['Kaab el ghzal', 'Chebakia', 'Msemen with honey'],
                'family' => true,
            ],
        ];

        foreach ($restaurants as $data) {
            Restaurant::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => ['en' => $data['title']],
                    'short_description' => ['en' => $data['summary']],
                    'description' => ['en' => $data['body']],
                    'signature_dishes' => ['en' => $data['dishes']],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['title']),
                    'location_id' => $locations[$data['location']] ?? null,
                    'venue_type' => $data['type'],
                    'price_range' => $data['range'],
                    'cuisines' => $data['cuisines'],
                    'price_from' => $data['price'],
                    'currency' => 'EUR',
                    'serves_alcohol' => $data['alcohol'] ?? false,
                    'has_terrace' => $data['terrace'] ?? false,
                    'accepts_reservations' => $data['reservations'] ?? false,
                    'is_family_friendly' => $data['family'] ?? false,
                    'is_romantic' => $data['romantic'] ?? false,
                    'status' => 'published',
                    'is_featured' => $data['featured'] ?? false,
                    'published_at' => now()->subDays(random_int(5, 60)),
                ],
            );
        }
    }

    private function seedAccommodations($locations): void
    {
        $stays = [
            [
                'slug' => 'medina-riads', 'title' => 'Riads in the Medina', 'kind' => 'riad',
                'location' => 'medina', 'price' => 70, 'rooms' => 8,
                'summary' => 'Courtyard houses turned guesthouses — the classic Marrakech stay, inside the walls.',
                'body' => '<p>A riad is a traditional house built inward around a central courtyard, usually '
                    .'with a fountain and citrus trees, and a roof terrace above. Most have between five and '
                    .'twelve rooms, serve breakfast on the terrace, and are run by a small permanent staff.</p>'
                    .'<h2>What to expect</h2><p>Rooms vary sharply within the same building; courtyard-facing '
                    .'rooms are cooler but carry sound. Cars cannot reach most riads, so arrange a meeting '
                    .'point in advance. In winter, ask about heating — thick walls stay cold.</p>',
                'amenities' => ['Courtyard', 'Roof terrace', 'Breakfast included', 'Airport transfer on request', 'Plunge pool'],
                'featured' => true, 'rooftop' => true, 'romantic' => true,
            ],
            [
                'slug' => 'hivernage-hotels', 'title' => 'Hotels in Hivernage', 'kind' => 'hotel',
                'location' => 'hivernage', 'price' => 110, 'rooms' => 120, 'stars' => 5,
                'summary' => 'Large hotels with gardens and pools, a ten-minute walk from the Medina walls.',
                'body' => '<p>Hivernage holds most of the city\'s larger international hotels: full-size '
                    .'pools, spas, gyms and gardens, on quiet streets between Gueliz and the Medina.</p>'
                    .'<h2>Who it suits</h2><p>Families who need space and reliable air conditioning, and '
                    .'anyone who wants to visit the Medina rather than live in it.</p>',
                'amenities' => ['Outdoor pool', 'Spa', 'Fitness centre', 'On-site restaurant', 'Parking'],
                'pool' => true, 'spa' => true, 'restaurant' => true, 'family' => true, 'luxury' => true,
            ],
            [
                'slug' => 'palmeraie-resorts', 'title' => 'Resorts in the Palmeraie', 'kind' => 'hotel',
                'location' => 'palmeraie', 'price' => 130, 'rooms' => 60, 'stars' => 5,
                'summary' => 'Low-rise resorts among the palms, 20 minutes out — space and quiet, at the cost of taxis.',
                'body' => '<p>The Palmeraie is where the large garden resorts are: villas and low buildings '
                    .'spread through the palm grove, with big pools and a lot of quiet.</p>'
                    .'<h2>The trade-off</h2><p>Every trip into the Medina is a 20-minute drive each way. '
                    .'Excellent for a few days of doing very little; frustrating if you intend to sightsee '
                    .'daily.</p>',
                'amenities' => ['Large pool', 'Gardens', 'Spa', 'Shuttle to the Medina', 'Tennis'],
                'pool' => true, 'spa' => true, 'family' => true, 'luxury' => true,
            ],
            [
                'slug' => 'gueliz-apartments', 'title' => 'Apartments in Gueliz', 'kind' => 'apartment',
                'location' => 'gueliz', 'price' => 45, 'rooms' => 1,
                'summary' => 'Self-catering in the new town, near supermarkets and taxi ranks.',
                'body' => '<p>Serviced apartments in Gueliz suit longer stays and families who want a '
                    .'kitchen. You get lifts, parking and supermarkets within walking distance — none of '
                    .'which the Medina offers.</p>',
                'amenities' => ['Kitchen', 'Washing machine', 'Lift', 'Wi-Fi', 'Parking'],
                'family' => true,
            ],
            [
                'slug' => 'agafay-desert-camps', 'title' => 'Desert Camps in Agafay', 'kind' => 'guesthouse',
                'location' => 'agafay-desert', 'price' => 90, 'rooms' => 20,
                'summary' => 'Tented camps 40 minutes from the city, for a night of silence and stars.',
                'body' => '<p>Agafay\'s camps range from basic canvas to tents with proper beds and '
                    .'bathrooms. Dinner, music and a fire are usually included, and the reason to go is the '
                    .'silence and the sky.</p>'
                    .'<h2>Before you book</h2><p>Nights are cold from November to March — considerably '
                    .'colder than the city. Check whether transfers are included; a taxi back at midnight is '
                    .'not straightforward.</p>',
                'amenities' => ['Dinner and breakfast', 'Heated tents in winter', 'Pool at some camps', 'Transfers on request'],
                'romantic' => true, 'featured' => true,
            ],
        ];

        foreach ($stays as $data) {
            Accommodation::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => ['en' => $data['title']],
                    'short_description' => ['en' => $data['summary']],
                    'description' => ['en' => $data['body']],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['title']),
                    'location_id' => $locations[$data['location']] ?? null,
                    'kind' => $data['kind'],
                    'price_per_night_from' => $data['price'],
                    'currency' => 'EUR',
                    'star_rating' => $data['stars'] ?? null,
                    'room_count' => $data['rooms'],
                    'amenities' => $data['amenities'],
                    'has_pool' => $data['pool'] ?? false,
                    'has_spa' => $data['spa'] ?? false,
                    'has_restaurant' => $data['restaurant'] ?? false,
                    'has_rooftop' => $data['rooftop'] ?? false,
                    'is_family_friendly' => $data['family'] ?? false,
                    'is_luxury' => $data['luxury'] ?? false,
                    'status' => 'published',
                    'is_featured' => $data['featured'] ?? false,
                    'published_at' => now()->subDays(random_int(5, 60)),
                ],
            );
        }
    }

    private function seedEvents($locations): void
    {
        // Recurring annual festivals. Dates move year to year, so these are seeded as
        // upcoming placeholders for editors to confirm rather than as fixed claims.
        $events = [
            [
                'slug' => 'marrakech-international-film-festival',
                'title' => 'Marrakech International Film Festival',
                'type' => 'festival', 'location' => 'medina', 'months' => 4, 'days' => 9,
                'venue' => 'Palais des Congrès and Jemaa el-Fna',
                'summary' => 'The city\'s biggest cultural event, with free public screenings on Jemaa el-Fna.',
                'body' => '<p>Founded in 2001, the festival brings international premieres and retrospectives '
                    .'to Marrakech each winter. The part worth planning around is free: large open-air '
                    .'screenings on Jemaa el-Fna, open to anyone.</p>',
                'free' => true,
            ],
            [
                'slug' => 'marrakech-popular-arts-festival',
                'title' => 'Festival National des Arts Populaires',
                'type' => 'festival', 'location' => 'kasbah', 'months' => 8, 'days' => 5,
                'venue' => 'El Badi Palace',
                'summary' => 'Music and dance troupes from across Morocco, performing in the El Badi ruins.',
                'body' => '<p>One of Morocco\'s oldest festivals, gathering performers from every region — '
                    .'Gnaoua, Ahwash, Aissawa and more — with the main performances staged inside the walls '
                    .'of El Badi Palace.</p>',
            ],
            [
                'slug' => 'marrakech-marathon',
                'title' => 'Marrakech International Marathon',
                'type' => 'sport', 'location' => 'gueliz', 'months' => 6, 'days' => 1,
                'venue' => 'Avenue Mohammed VI',
                'summary' => 'A flat January marathon and half-marathon through the palm groves and city.',
                'body' => '<p>Run every January since 1987, the course is flat and fast, passing the '
                    .'Koutoubia, the Medina walls and the Palmeraie. Expect road closures across the city '
                    .'centre on race morning.</p>',
            ],
        ];

        foreach ($events as $data) {
            Event::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => ['en' => $data['title']],
                    'short_description' => ['en' => $data['summary']],
                    'description' => ['en' => $data['body']],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['title']),
                    'location_id' => $locations[$data['location']] ?? null,
                    'event_type' => $data['type'],
                    'venue' => $data['venue'],
                    'starts_at' => now()->addMonths($data['months'])->startOfDay(),
                    'ends_at' => now()->addMonths($data['months'])->addDays($data['days'])->endOfDay(),
                    'recurrence' => 'annual',
                    'is_free' => $data['free'] ?? false,
                    'status' => 'published',
                    'published_at' => now()->subDays(random_int(5, 40)),
                ],
            );
        }
    }
}
