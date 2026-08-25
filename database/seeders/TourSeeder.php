<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Places\Models\Place;
use App\Domain\Tours\Models\Tour;
use App\Support\PlaceholderImage;
use Illuminate\Database\Seeder;

/** Day trips and excursions from Marrakech, with itinerary stops (master prompt §6). */
class TourSeeder extends Seeder
{
    public function run(): void
    {
        $locations = Location::pluck('id', 'slug');
        $categories = Category::pluck('id', 'slug');

        $tours = [
            [
                'slug' => 'atlas-mountains-three-valleys-day-trip',
                'title' => 'Atlas Mountains & Three Valleys Day Trip',
                'destination' => 'atlas-mountains', 'category' => 'mountains',
                'price' => 35, 'hours' => 9, 'transport' => 'minibus',
                'summary' => 'Berber villages, walnut groves and a mule ride, an hour south of the city.',
                'body' => '<p>The standard Three Valleys trip runs south into the High Atlas through the '
                    .'Asni, Ourika and Oukaimeden valleys, stopping at Berber villages, an argan '
                    .'co-operative and a viewpoint or two, usually with lunch beside a river.</p>'
                    .'<h2>Be realistic about the day</h2><p>It is a long drive for a moderate amount of '
                    .'walking, and the argan and carpet stops are commercial. What makes it worthwhile is '
                    .'the landscape change: within ninety minutes you go from a hot flat city to snow-tipped '
                    .'mountains and cold running water.</p>',
                'included' => ['Air-conditioned transport', 'English-speaking driver', 'Hotel pickup and drop-off'],
                'excluded' => ['Lunch', 'Mule ride', 'Guide gratuities'],
                'stops' => [
                    ['Asni Valley', 'A market village and the gateway to the Toubkal region.', 45],
                    ['Moulay Brahim Gorge', 'A narrow gorge with a shrine above the road.', 30],
                    ['Ourika Valley', 'Riverside restaurants and terraced fields.', 120],
                    ['Berber house visit', 'Tea in a family home, with the argan process explained.', 60],
                ],
                'featured' => true, 'cancellation' => true, 'pickup' => true, 'family' => true,
            ],
            [
                'slug' => 'agafay-desert-dinner-sunset',
                'title' => 'Agafay Desert Sunset Dinner & Camel Ride',
                'destination' => 'agafay-desert', 'category' => 'desert',
                'price' => 60, 'hours' => 6, 'transport' => '4x4',
                'summary' => 'Sunset over the stone desert, a short camel ride and dinner under the stars.',
                'body' => '<p>Agafay\'s appeal is proximity: 40 minutes from Marrakech you are in genuine '
                    .'silence, on pale rocky hills with the Atlas behind. Evening trips combine a camel ride '
                    .'or quad session, sunset from a ridge, and dinner at a desert camp with music.</p>'
                    .'<h2>Not the Sahara</h2><p>Agafay has no sand dunes. Operators photograph it to look '
                    .'like Merzouga; it does not. Taken on its own terms — a stone desert, close to the city, '
                    .'with an enormous sky — it is excellent, and it saves an eighteen-hour round trip.</p>',
                'included' => ['4x4 transfer', 'Camel ride', 'Three-course dinner', 'Live music', 'Hotel transfers'],
                'excluded' => ['Alcohol', 'Quad biking upgrade', 'Gratuities'],
                'stops' => [
                    ['Sunset ridge', 'A viewpoint over the Agafay hills as the light goes.', 45],
                    ['Camel ride', 'A short ride along the valley floor.', 40],
                    ['Desert camp dinner', 'Moroccan dinner under the stars with Gnaoua musicians.', 120],
                ],
                'featured' => true, 'cancellation' => true, 'pickup' => true, 'romantic' => true, 'luxury' => true,
            ],
            [
                'slug' => 'essaouira-day-trip',
                'title' => 'Essaouira Day Trip from Marrakech',
                'destination' => 'essaouira', 'category' => 'coast',
                'price' => 30, 'hours' => 12, 'transport' => 'minibus',
                'summary' => 'The Atlantic port town: ramparts, a working fishing harbour and grilled sardines.',
                'body' => '<p>Essaouira is about two and a half hours west, and the change is total — '
                    .'Atlantic wind, blue shutters, gulls, and a walled medina that is flat, gridded and '
                    .'easy to navigate after Marrakech.</p>'
                    .'<h2>How the day works</h2><p>Most trips leave around 07:30, stop at an argan '
                    .'co-operative on the way, give you four to five free hours in town, and return by early '
                    .'evening. That is enough for the ramparts, the harbour and lunch, but not for the '
                    .'beach.</p>',
                'included' => ['Air-conditioned minibus', 'Driver', 'Hotel pickup', 'Argan co-operative stop'],
                'excluded' => ['Lunch', 'Guided tour of the medina', 'Gratuities'],
                'stops' => [
                    ['Argan co-operative', 'A women\'s co-operative on the Essaouira road.', 30],
                    ['Skala de la Ville', 'The sea bastion and its brass cannons.', 45],
                    ['Fishing port', 'The blue boats and the morning catch auction.', 45],
                    ['Medina free time', 'Time to eat and browse the woodworkers\' souks.', 180],
                ],
                'cancellation' => true, 'pickup' => true, 'family' => true,
            ],
            [
                'slug' => 'ouzoud-waterfalls-day-trip',
                'title' => 'Ouzoud Waterfalls Day Trip',
                'destination' => 'ouzoud-waterfalls', 'category' => 'waterfalls',
                'price' => 25, 'hours' => 10, 'transport' => 'minibus',
                'summary' => "Morocco's highest waterfalls, a boat under the spray and wild macaques.",
                'body' => '<p>Ouzoud drops around 110 metres in three tiers into a green gorge about three '
                    .'hours north-east of Marrakech. You walk down through olive groves to the base, where '
                    .'small boats take you close enough to the falls to get wet.</p>'
                    .'<h2>What to bring</h2><p>Proper shoes — the descent is steep, uneven and slippery in '
                    .'spray. Barbary macaques live in the olive groves; they are wild, and feeding them is '
                    .'discouraged for good reason.</p>',
                'included' => ['Transport', 'Driver', 'Hotel pickup', 'Local guide at the falls'],
                'excluded' => ['Lunch', 'Boat ride', 'Gratuities'],
                'stops' => [
                    ['Olive grove descent', 'The path down through terraced olive groves.', 40],
                    ['Base of the falls', 'Boats run close to the foot of the cascade.', 60],
                    ['Riverside lunch', 'Restaurants on terraces facing the falls.', 90],
                ],
                'cancellation' => true, 'pickup' => true, 'family' => true,
            ],
            [
                'slug' => 'ait-ben-haddou-ouarzazate-day-trip',
                'title' => 'Ait Ben Haddou & Ouarzazate Day Trip',
                'destination' => 'ait-ben-haddou', 'category' => 'desert',
                'price' => 45, 'hours' => 13, 'transport' => 'minibus',
                'summary' => 'Over the Tizi n\'Tichka pass to the fortified earthen village on the caravan route.',
                'body' => '<p>This is the longest of the standard day trips and the most spectacular drive: '
                    .'the Tizi n\'Tichka pass crosses the High Atlas at 2,260 metres before dropping to the '
                    .'pre-Saharan south.</p>'
                    .'<h2>Ait Ben Haddou</h2><p>A ksar of earthen buildings inside defensive walls, a UNESCO '
                    .'World Heritage Site since 1987 and a filming location many visitors recognise before '
                    .'they arrive. Crossing the riverbed and climbing to the granary at the top takes about '
                    .'an hour.</p>'
                    .'<h2>The trade-off</h2><p>Roughly eight hours in a vehicle for three on the ground. If '
                    .'you can spare a night, doing it as an overnight to the desert is a far better trip.</p>',
                'included' => ['Transport over the Tizi n\'Tichka', 'Driver', 'Hotel pickup'],
                'excluded' => ['Lunch', 'Local guide at the ksar', 'Atlas Studios entry'],
                'stops' => [
                    ['Tizi n\'Tichka pass', 'The High Atlas crossing at 2,260m.', 30],
                    ['Ait Ben Haddou', 'The fortified ksar and its granary.', 150],
                    ['Ouarzazate', 'The film studios and Taourirt Kasbah.', 90],
                ],
                'cancellation' => true, 'pickup' => true,
            ],
            [
                'slug' => 'ourika-valley-half-day',
                'title' => 'Ourika Valley Half-Day Trip',
                'destination' => 'ourika-valley', 'category' => 'mountains',
                'price' => 20, 'hours' => 5, 'transport' => 'car',
                'summary' => 'The closest escape from the heat: a river valley 35km from the city.',
                'body' => '<p>Ourika is the nearest of the Atlas valleys and the easiest half-day out of '
                    .'Marrakech. The road follows the river past terraced fields to Setti Fatma, where '
                    .'restaurants put tables directly in the water and a path climbs to a series of small '
                    .'waterfalls.</p>'
                    .'<h2>Good to know</h2><p>Busiest at weekends, when Marrakchis come out for the day. '
                    .'The waterfall scramble needs proper shoes, and self-appointed guides at the trailhead '
                    .'will offer to help — agree a price first or decline clearly.</p>',
                'included' => ['Transport', 'Driver', 'Hotel pickup'],
                'excluded' => ['Lunch', 'Waterfall guide', 'Gratuities'],
                'stops' => [
                    ['Setti Fatma', 'Riverside restaurants at the head of the valley.', 120],
                    ['Waterfall path', 'A scramble to the first of seven falls.', 90],
                ],
                'cancellation' => true, 'pickup' => true, 'family' => true,
            ],
        ];

        foreach ($tours as $data) {
            $tour = Tour::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => ['en' => $data['title']],
                    'short_description' => ['en' => $data['summary']],
                    'description' => ['en' => $data['body']],
                    'included' => ['en' => $data['included']],
                    'excluded' => ['en' => $data['excluded']],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['title']),
                    'tour_type' => 'day_trip',
                    'location_id' => $locations['marrakech'] ?? null,
                    'destination_location_id' => $locations[$data['destination']] ?? null,
                    'price_from' => $data['price'],
                    'currency' => 'EUR',
                    'duration_minutes' => $data['hours'] * 60,
                    'duration_days' => 1,
                    'departure_point' => 'Your hotel or riad in Marrakech',
                    'transport' => $data['transport'],
                    'languages' => ['English', 'French', 'Spanish'],
                    'group_size_max' => 16,
                    'has_free_cancellation' => $data['cancellation'] ?? false,
                    'has_hotel_pickup' => $data['pickup'] ?? false,
                    'is_family_friendly' => $data['family'] ?? false,
                    'is_luxury' => $data['luxury'] ?? false,
                    'status' => 'published',
                    'is_featured' => $data['featured'] ?? false,
                    'published_at' => now()->subDays(random_int(5, 80)),
                ],
            );

            if (isset($categories[$data['category']])) {
                $tour->categories()->syncWithoutDetaching([
                    $categories[$data['category']] => ['is_primary' => true],
                ]);
            }

            // Rebuilt each run so edits to the seed data are reflected rather than duplicated.
            $tour->stops()->delete();

            foreach ($data['stops'] as $position => [$stopTitle, $stopBody, $minutes]) {
                $tour->stops()->create([
                    'title' => ['en' => $stopTitle],
                    'description' => ['en' => $stopBody],
                    'day' => 1,
                    'position' => $position,
                    'duration_minutes' => $minutes,
                    'place_id' => Place::where('slug', str($stopTitle)->slug()->value())->value('id'),
                ]);
            }
        }
    }
}
