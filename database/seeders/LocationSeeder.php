<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Location;
use App\Support\PlaceholderImage;
use Illuminate\Database\Seeder;

/**
 * Real Marrakech neighbourhoods and the destinations people day-trip to (master prompt §42).
 *
 * Coordinates are genuine. Distances are road distances from the Medina, rounded.
 */
class LocationSeeder extends Seeder
{
    public function run(): void
    {
        $city = Location::updateOrCreate(
            ['slug' => 'marrakech'],
            [
                'name' => ['en' => 'Marrakech'],
                'type' => 'city',
                'latitude' => 31.6295,
                'longitude' => -7.9811,
                'zoom' => 13,
                'is_active' => true,
                'short_description' => ['en' => 'The Red City, at the foot of the Atlas Mountains.'],
            ],
        );

        $neighbourhoods = [
            [
                'slug' => 'medina',
                'name' => 'Medina',
                'lat' => 31.6295, 'lng' => -7.9811, 'position' => 1,
                'summary' => 'The walled old city: souks, palaces, riads and Jemaa el-Fna.',
                'body' => '<p>The Medina is the Marrakech most people picture — a walled, largely car-free '
                    .'old city of narrow derbs, courtyard houses and covered souks, listed as a UNESCO World '
                    .'Heritage Site since 1985. Nearly everything a first-time visitor wants to see is inside '
                    .'these walls, and the streets are genuinely disorienting, which is part of the appeal.</p>'
                    .'<h2>Who it suits</h2><p>Stay here if you want to walk everywhere and do not mind noise, '
                    .'luggage over cobbles and a taxi that can only get you to the nearest gate. It suits '
                    .'first-time visitors and anyone who wants to be in the middle of things.</p>'
                    .'<h2>Getting around</h2><p>On foot. Cars cannot reach most riads; your host will usually '
                    .'meet you at the closest vehicle access point. Keep the name of your nearest gate — Bab '
                    .'Doukkala, Bab Agnaou, Bab Laksour — written down, as it is far more useful to a taxi '
                    .'driver than a street name.</p>',
            ],
            [
                'slug' => 'gueliz',
                'name' => 'Gueliz',
                'lat' => 31.6377, 'lng' => -8.0119, 'position' => 2,
                'summary' => 'The modern city centre: boulevards, galleries and restaurants.',
                'body' => '<p>Gueliz is the ville nouvelle laid out during the French protectorate, and it '
                    .'still feels like a different city from the Medina: wide pavements, grid streets, cafés '
                    .'with terraces and shops that keep predictable hours.</p>'
                    .'<h2>Who it suits</h2><p>Repeat visitors, anyone travelling with small children or heavy '
                    .'luggage, and anyone who wants a wine list without hunting for one. It is about a 25-minute '
                    .'walk or a short taxi ride from Jemaa el-Fna.</p>',
            ],
            [
                'slug' => 'hivernage',
                'name' => 'Hivernage',
                'lat' => 31.6234, 'lng' => -8.0106, 'position' => 3,
                'summary' => 'Quiet, green and hotel-heavy, between Gueliz and the Medina walls.',
                'body' => '<p>Hivernage is a low-density district of large hotels, gardens and nightlife venues '
                    .'sitting between Gueliz and the Medina walls. It is quiet, leafy and well suited to '
                    .'travellers who want a pool and space.</p>',
            ],
            [
                'slug' => 'kasbah',
                'name' => 'Kasbah',
                'lat' => 31.6170, 'lng' => -7.9868, 'position' => 4,
                'summary' => 'The southern royal quarter: Saadian Tombs, El Badi and Bab Agnaou.',
                'body' => '<p>The Kasbah is the old royal quarter in the south of the Medina, home to the '
                    .'Saadian Tombs, El Badi Palace and the monumental Bab Agnaou gate. It is noticeably '
                    .'calmer than the central souks.</p>',
            ],
            [
                'slug' => 'mellah',
                'name' => 'Mellah',
                'lat' => 31.6206, 'lng' => -7.9822, 'position' => 5,
                'summary' => 'The historic Jewish quarter, with its spice market and cemetery.',
                'body' => '<p>Founded in the 16th century, the Mellah was the Jewish quarter of Marrakech. '
                    .'Today it holds the Lazama Synagogue, the Miâara cemetery and a spice and jewellery '
                    .'market that is markedly less touristed than the main souks.</p>',
            ],
            [
                'slug' => 'palmeraie',
                'name' => 'Palmeraie',
                'lat' => 31.6704, 'lng' => -7.9490, 'position' => 6,
                'summary' => 'A palm grove north-east of the city, full of resorts and camel tracks.',
                'body' => '<p>The Palmeraie is a large palm grove on the north-eastern edge of Marrakech, '
                    .'now mostly given over to resorts, golf courses and short camel rides. It is a 20-minute '
                    .'drive from the Medina and only makes sense if you want space and a pool.</p>',
            ],
            [
                'slug' => 'sidi-ghanem',
                'name' => 'Sidi Ghanem',
                'lat' => 31.6836, 'lng' => -8.0553, 'position' => 7,
                'summary' => 'The industrial district turned design quarter.',
                'body' => '<p>Sidi Ghanem is an industrial zone north of the city that has become the place '
                    .'to buy Moroccan design directly from the workshops that supply the riads — ceramics, '
                    .'textiles, leather and lighting. Most showrooms close by late afternoon and at weekends.</p>',
            ],
            [
                'slug' => 'agdal',
                'name' => 'Agdal',
                'lat' => 31.6003, 'lng' => -7.9833, 'position' => 8,
                'summary' => 'Historic royal gardens and a quiet residential district to the south.',
                'body' => '<p>The Agdal Gardens are a vast 12th-century royal orchard south of the Kasbah, '
                    .'irrigated by a system of channels fed from the Atlas. The surrounding district is '
                    .'residential and quiet.</p>',
            ],
            [
                'slug' => 'chrifia',
                'name' => 'Chrifia',
                'lat' => 31.5471, 'lng' => -8.0201, 'position' => 9,
                'summary' => 'Rural outskirts south of the city, on the road to the Agafay desert.',
                'body' => '<p>Chrifia sits on the southern outskirts of Marrakech, where the city thins into '
                    .'countryside on the road towards Agafay. It is mostly of interest as the location of '
                    .'several out-of-town guesthouses and event venues.</p>',
            ],
        ];

        foreach ($neighbourhoods as $data) {
            Location::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'parent_id' => $city->id,
                    'name' => ['en' => $data['name']],
                    'short_description' => ['en' => $data['summary']],
                    'description' => ['en' => $data['body']],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['name']),
                    'type' => 'neighbourhood',
                    'latitude' => $data['lat'],
                    'longitude' => $data['lng'],
                    'position' => $data['position'],
                    'is_active' => true,
                    'show_in_nav' => $data['position'] <= 6,
                ],
            );
        }

        // Day-trip destinations, used as tour destinations and in "from Marrakech" copy.
        $destinations = [
            ['slug' => 'agafay-desert', 'name' => 'Agafay Desert', 'lat' => 31.4333, 'lng' => -8.2167, 'km' => 40,
                'summary' => 'A stony desert of pale hills 40km from Marrakech — no dunes, but genuine silence.'],
            ['slug' => 'atlas-mountains', 'name' => 'Atlas Mountains', 'lat' => 31.1381, 'lng' => -7.9187, 'km' => 65,
                'summary' => 'Berber villages, walnut valleys and North Africa\'s highest peaks.'],
            ['slug' => 'ourika-valley', 'name' => 'Ourika Valley', 'lat' => 31.2833, 'lng' => -7.7667, 'km' => 35,
                'summary' => 'A green river valley in the foothills, with waterfalls and riverside cafés.'],
            ['slug' => 'essaouira', 'name' => 'Essaouira', 'lat' => 31.5085, 'lng' => -9.7595, 'km' => 175,
                'summary' => 'A windswept Atlantic port town with ramparts, gulls and grilled fish.'],
            ['slug' => 'ouzoud-waterfalls', 'name' => 'Ouzoud Waterfalls', 'lat' => 32.0153, 'lng' => -6.7194, 'km' => 150,
                'summary' => 'Morocco\'s highest waterfalls, dropping 110 metres in three tiers.'],
            ['slug' => 'ait-ben-haddou', 'name' => 'Ait Ben Haddou', 'lat' => 31.0470, 'lng' => -7.1318, 'km' => 190,
                'summary' => 'A fortified earthen village on the old caravan route, and a UNESCO site.'],
        ];

        foreach ($destinations as $index => $data) {
            Location::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => ['en' => $data['name']],
                    'short_description' => ['en' => $data['summary']],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['name']),
                    'type' => 'destination',
                    'latitude' => $data['lat'],
                    'longitude' => $data['lng'],
                    'distance_km' => $data['km'],
                    'position' => 20 + $index,
                    'is_active' => true,
                ],
            );
        }
    }
}
