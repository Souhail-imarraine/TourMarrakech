<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Activities\Models\Activity;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Itineraries\Models\Itinerary;
use App\Domain\Places\Models\Place;
use App\Domain\Tours\Models\Tour;
use App\Support\PlaceholderImage;
use Illuminate\Database\Seeder;

/**
 * Curated itineraries assembled from content that already exists on the site.
 *
 * Steps reference real Places, Activities, Tours and Restaurants by slug, so timings and
 * prices come from those records rather than being restated here — an itinerary can never
 * quote a price that contradicts the page it links to. Totals are computed by the
 * ItineraryItem observer, not written by hand.
 */
class ItinerarySeeder extends Seeder
{
    public function run(): void
    {
        $lookup = [
            'place' => Place::pluck('id', 'slug'),
            'activity' => Activity::pluck('id', 'slug'),
            'tour' => Tour::pluck('id', 'slug'),
            'restaurant' => Restaurant::pluck('id', 'slug'),
        ];

        $classes = [
            'place' => Place::class,
            'activity' => Activity::class,
            'tour' => Tour::class,
            'restaurant' => Restaurant::class,
        ];

        foreach ($this->definitions() as $data) {
            $itinerary = Itinerary::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => ['en' => $data['title']],
                    'excerpt' => ['en' => $data['excerpt']],
                    'short_description' => ['en' => $data['excerpt']],
                    'description' => ['en' => $data['body']],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['title']),
                    'days' => $data['days'],
                    'audience' => $data['audience'] ?? 'general',
                    'pace' => $data['pace'] ?? 'balanced',
                    'status' => 'published',
                    'is_featured' => $data['featured'] ?? false,
                    'published_at' => now()->subDays(random_int(5, 60)),
                ],
            );

            // Rebuilt each run so edits to the definitions take effect rather than stacking.
            $itinerary->items()->delete();

            foreach ($data['items'] as $position => $item) {
                [$day, $type, $slug, $time, $notes] = array_pad($item, 5, null);

                $itinerary->items()->create([
                    'day' => $day,
                    'position' => $position,
                    'itemable_type' => $type !== null && isset($lookup[$type][$slug]) ? $type : null,
                    'itemable_id' => $type !== null ? ($lookup[$type][$slug] ?? null) : null,
                    // Free-text steps carry their own title; linked ones inherit it.
                    'title' => $type === null ? ['en' => $slug] : null,
                    'notes' => $notes !== null ? ['en' => $notes] : null,
                    'start_time' => $time,
                ]);
            }

            $itinerary->recalculateTotals();
        }
    }

    /** @return list<array<string, mixed>> */
    private function definitions(): array
    {
        return [
            [
                'slug' => '1-day-in-marrakech',
                'title' => '1 Day in Marrakech',
                'days' => 1,
                'featured' => true,
                'excerpt' => 'One day is tight, but it is enough for the Medina\'s essentials if you '
                    .'start early and accept you will not see everything.',
                'body' => '<p>A single day means choosing. This route keeps everything inside the '
                    .'Medina walls so you walk rather than sit in taxis, and it ends where the city is '
                    .'at its best — the square at dusk.</p>'
                    .'<h2>Before you start</h2><p>Wear shoes you can walk five or six kilometres in on '
                    .'uneven ground, carry water, and expect to get briefly lost in the souks. That is '
                    .'part of it.</p>',
                'items' => [
                    [1, 'place', 'koutoubia-mosque', '09:00', 'Start here to get your bearings — the minaret is visible from most of the Medina.'],
                    [1, 'place', 'bahia-palace', '09:45', 'Arrive at opening; the courtyards fill with coach groups by mid-morning.'],
                    [1, 'restaurant', 'mint-tea-and-pastries', '11:15', 'A short stop before the souks.'],
                    [1, 'place', 'souk-semmarine', '11:45', 'Walk north up the main artery and let the side souks pull you off it.'],
                    [1, 'place', 'ben-youssef-madrasa', '14:00', 'The finest interior in the city, and quieter in the afternoon.'],
                    [1, 'activity', 'rooftop-sunset-jemaa-el-fna', '18:00', 'Be on a terrace 45 minutes before sunset for a front-row table.'],
                    [1, 'restaurant', 'jemaa-el-fna-food-stalls', '19:30', 'Eat where Moroccan families are eating, and confirm prices before ordering.'],
                ],
            ],
            [
                'slug' => '2-days-in-marrakech',
                'title' => '2 Days in Marrakech',
                'days' => 2,
                'excerpt' => 'Two days covers the Medina properly and leaves an afternoon for the '
                    .'gardens outside the walls.',
                'body' => '<p>The second day is what turns a rushed visit into a real one: it buys you '
                    .'the Kasbah monuments and an unhurried afternoon in Gueliz.</p>',
                'items' => [
                    [1, 'place', 'koutoubia-mosque', '09:00', null],
                    [1, 'place', 'bahia-palace', '09:45', null],
                    [1, 'place', 'souk-semmarine', '11:30', null],
                    [1, 'activity', 'medina-walking-tour', '14:30', 'Worth it on day one — it makes the rest of the trip easier to navigate.'],
                    [1, 'activity', 'rooftop-sunset-jemaa-el-fna', '18:00', null],
                    [2, 'place', 'el-badi-palace', '09:30', 'Little shade here; go early and bring water.'],
                    [2, 'place', 'saadian-tombs', '10:45', 'Small site, long queue for the main chamber.'],
                    [2, 'place', 'majorelle-garden', '14:00', 'Book a timed slot online in advance — walk-ups queue.'],
                    [2, 'restaurant', 'gueliz-modern-dining', '19:30', 'Stay in Gueliz for dinner rather than walking back.'],
                ],
            ],
            [
                'slug' => '3-days-in-marrakech',
                'title' => '3 Days in Marrakech',
                'days' => 3,
                'featured' => true,
                'excerpt' => 'The sweet spot: two days in the city at a comfortable pace, and a third '
                    .'spent out of it.',
                'body' => '<p>Three days is what most first-time visitors should book. You see the '
                    .'Medina without rushing, you get the monuments, and you still have a full day for '
                    .'the mountains or the desert — which is what people remember.</p>'
                    .'<h2>Why the third day matters</h2><p>Marrakech sits an hour from the High Atlas '
                    .'and forty minutes from a stone desert. Leaving the city for a day is not a '
                    .'detour from the trip; for many people it is the best part of it.</p>',
                'items' => [
                    [1, 'place', 'koutoubia-mosque', '09:00', null],
                    [1, 'place', 'bahia-palace', '09:45', null],
                    [1, 'place', 'souk-semmarine', '11:30', null],
                    [1, 'activity', 'rooftop-sunset-jemaa-el-fna', '18:00', null],
                    [1, 'restaurant', 'jemaa-el-fna-food-stalls', '19:30', null],
                    [2, 'place', 'ben-youssef-madrasa', '09:00', 'Go at opening; the courtyard is small and fills fast.'],
                    [2, 'place', 'el-badi-palace', '11:00', null],
                    [2, 'place', 'saadian-tombs', '12:15', null],
                    [2, 'place', 'majorelle-garden', '15:30', null],
                    [2, 'restaurant', 'medina-rooftop-dining', '19:30', null],
                    [3, 'tour', 'agafay-desert-dinner-sunset', '15:00', 'An afternoon departure leaves the morning free.'],
                    [3, 'activity', 'traditional-hammam-spa', '10:00', 'The correct way to end three days of walking.'],
                ],
            ],
            [
                'slug' => '5-days-in-marrakech',
                'title' => '5 Days in Marrakech',
                'days' => 5,
                'excerpt' => 'Five days lets you add the Atlas and the coast without losing the city itself.',
                'body' => '<p>This is the length most people wish they had booked. The city takes two '
                    .'to three days; the rest goes on the trips that need a full day each.</p>',
                'items' => [
                    [1, 'place', 'koutoubia-mosque', '09:00', null],
                    [1, 'place', 'bahia-palace', '10:00', null],
                    [1, 'place', 'souk-semmarine', '11:30', null],
                    [1, 'activity', 'rooftop-sunset-jemaa-el-fna', '18:00', null],
                    [2, 'place', 'ben-youssef-madrasa', '09:00', null],
                    [2, 'place', 'el-badi-palace', '11:00', null],
                    [2, 'place', 'saadian-tombs', '12:15', null],
                    [2, 'activity', 'marrakech-cooking-class', '15:00', null],
                    [3, 'tour', 'atlas-mountains-three-valleys-day-trip', '08:00', 'A long day — an early start is unavoidable.'],
                    [4, 'tour', 'essaouira-day-trip', '07:30', 'Two and a half hours each way; many people wish they had stayed the night.'],
                    [5, 'place', 'majorelle-garden', '09:30', null],
                    [5, 'activity', 'traditional-hammam-spa', '14:00', null],
                    [5, 'restaurant', 'gueliz-modern-dining', '19:30', null],
                ],
            ],
            [
                'slug' => 'marrakech-with-kids',
                'title' => 'Marrakech with Kids: A 3-Day Plan',
                'days' => 3,
                'audience' => 'families',
                'pace' => 'relaxed',
                'excerpt' => 'Shorter days, more shade and fewer museums — a plan that survives contact '
                    .'with actual children.',
                'body' => '<p>The usual Marrakech itinerary is a lot of walking on hard ground in heat, '
                    .'which is where family trips come unstuck. This plan front-loads the mornings, '
                    .'keeps afternoons free and picks the sights that hold attention.</p>'
                    .'<h2>The non-negotiables</h2><p>Book somewhere with a pool. Come back to it after '
                    .'lunch. Nobody enjoys the souks at 3pm in August.</p>',
                'items' => [
                    [1, 'place', 'koutoubia-mosque', '09:00', 'Open, shaded gardens and space to run.'],
                    [1, 'place', 'menara-gardens', '10:30', 'A park rather than a monument — easy with a pushchair.'],
                    [1, 'activity', 'rooftop-sunset-jemaa-el-fna', '18:00', 'Watching the square fill from above is safer and calmer than being in it.'],
                    [2, 'place', 'le-jardin-secret', '09:30', 'Quiet, compact, and there is a café for regrouping.'],
                    [2, 'activity', 'camel-ride-palmeraie', '16:00', 'Short and gentle; check the animals look well kept before agreeing.'],
                    [3, 'tour', 'ourika-valley-half-day', '09:00', 'Riverside tables and cold water — the easiest escape from the heat.'],
                ],
            ],
            [
                'slug' => 'marrakech-on-a-budget',
                'title' => 'Marrakech on a Budget: 3 Days',
                'days' => 3,
                'audience' => 'budget',
                'excerpt' => 'Three days built around free and cheap sights, without feeling like you '
                    .'missed the city.',
                'body' => '<p>Marrakech is generous to a tight budget. The square, the souks, the '
                    .'Koutoubia gardens and the Mellah market cost nothing, and street food is both the '
                    .'cheapest and one of the best things you will eat.</p>',
                'items' => [
                    [1, 'activity', 'free-medina-orientation-walk', '09:00', 'Costs nothing and makes the whole trip easier.'],
                    [1, 'place', 'souk-semmarine', '11:00', null],
                    [1, 'restaurant', 'jemaa-el-fna-food-stalls', '19:00', 'Confirm prices before ordering and refuse what you did not ask for.'],
                    [2, 'place', 'mellah-spice-market', '09:30', 'Cheaper and calmer than the main souks.'],
                    [2, 'place', 'koutoubia-mosque', '11:30', null],
                    [2, 'place', 'menara-gardens', '16:00', null],
                    [3, 'place', 'bahia-palace', '09:30', 'If you pay one admission on this trip, make it this one.'],
                    [3, 'activity', 'rooftop-sunset-jemaa-el-fna', '18:00', 'The price of a mint tea buys the best view in the city.'],
                ],
            ],
        ];
    }
}
