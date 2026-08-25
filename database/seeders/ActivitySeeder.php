<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Activities\Models\Activity;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Support\PlaceholderImage;
use Illuminate\Database\Seeder;

/**
 * Things to do in Marrakech.
 *
 * As with places, prices are indicative starting values for editors — typical market
 * rates rather than quotes from a named operator — and the verification dates stay null
 * until a human checks them (master prompt §27). No ratings are invented (§12).
 */
class ActivitySeeder extends Seeder
{
    public function run(): void
    {
        $locations = Location::pluck('id', 'slug');
        $categories = Category::pluck('id', 'slug');

        $activities = [
            [
                'slug' => 'marrakech-cooking-class',
                'title' => 'Moroccan Cooking Class',
                'category' => 'cooking-classes',
                'location' => 'medina',
                'price' => 45, 'duration' => 240, 'difficulty' => 'easy',
                'summary' => 'Shop the souk for ingredients, then cook a tagine and salads in a riad kitchen.',
                'body' => '<p>The better cooking classes in Marrakech begin at a market rather than a '
                    .'kitchen. You walk to a local souk with the cook, buy what you are going to use, and '
                    .'have the differences between the spice blends explained while you handle them — which '
                    .'is the part most people find useful later.</p>'
                    .'<h2>What you cook</h2><p>Typically a tagine (chicken with preserved lemon and olives, '
                    .'or lamb with prunes), two or three of the cooked salads that open a Moroccan meal, and '
                    .'bread. Some classes add msemen, the layered flatbread, which is harder than it looks.</p>'
                    .'<h2>Practicalities</h2><p>Around four hours including the market. Vegetarian versions '
                    .'are standard if requested when booking. You eat what you cook, so do not book lunch '
                    .'afterwards.</p>',
                'included' => ['Market visit with a guide', 'All ingredients', 'Recipe booklet', 'The meal you cook', 'Mint tea'],
                'excluded' => ['Hotel transfers', 'Alcoholic drinks', 'Gratuities'],
                'family' => true, 'featured' => true, 'min_age' => 8,
            ],
            [
                'slug' => 'agafay-desert-quad-biking',
                'title' => 'Agafay Desert Quad Biking',
                'category' => 'quad-biking',
                'location' => 'agafay-desert',
                'price' => 55, 'duration' => 180, 'difficulty' => 'moderate',
                'summary' => 'Ride the stony hills of Agafay, 40km from the city, with the Atlas on the horizon.',
                'body' => '<p>Agafay is not a sand desert — it is a rocky, lunar landscape of pale hills that '
                    .'photographs beautifully and sits about 40 minutes from Marrakech. That proximity is why '
                    .'most desert activities sold in the city happen here rather than in the Sahara, which is '
                    .'a nine-hour drive away.</p>'
                    .'<h2>What the ride is like</h2><p>Automatic quads, a short briefing and practice loop, '
                    .'then roughly two hours on tracks through the hills with a stop for mint tea at a Berber '
                    .'house. Dust is constant; a scarf and closed shoes matter more than you expect.</p>',
                'included' => ['Quad bike and fuel', 'Helmet and goggles', 'Instructor', 'Mint tea stop', 'Hotel transfers'],
                'excluded' => ['Gratuities', 'Personal insurance'],
                'min_age' => 16, 'featured' => true,
            ],
            [
                'slug' => 'traditional-hammam-spa',
                'title' => 'Traditional Hammam & Argan Massage',
                'category' => 'hammam',
                'location' => 'medina',
                'price' => 35, 'duration' => 90, 'difficulty' => 'easy',
                'summary' => 'The Moroccan steam bath ritual: black soap, a gommage scrub, rhassoul clay and oil.',
                'body' => '<p>A hammam is a steam bath and a scrub, and it is a normal part of the week for '
                    .'most Moroccans rather than a luxury. The sequence is consistent: steam to open the '
                    .'pores, black olive soap, then a vigorous exfoliation with a kessa glove that removes a '
                    .'startling amount of skin, followed by rhassoul clay and argan oil.</p>'
                    .'<h2>Public or private</h2><p>Neighbourhood hammams cost a few dirhams, are single-sex, '
                    .'and you bring your own supplies — an excellent experience if you are comfortable being '
                    .'scrubbed briskly by a stranger. Riad and spa hammams cost far more, are gentler, and '
                    .'come with a massage. Both are legitimate; they are simply different things.</p>',
                'included' => ['Steam room access', 'Black soap and gommage scrub', 'Rhassoul clay wrap', 'Argan oil massage', 'Towels and mint tea'],
                'excluded' => ['Gratuities', 'Transfers'],
                'romantic' => true, 'featured' => true, 'min_age' => 16,
            ],
            [
                'slug' => 'hot-air-balloon-marrakech',
                'title' => 'Hot Air Balloon Flight over Marrakech',
                'category' => 'hot-air-balloon',
                'location' => 'marrakech',
                'price' => 190, 'duration' => 240, 'difficulty' => 'easy',
                'summary' => 'A dawn flight over the palm groves and desert plateau, with the Atlas to the south.',
                'body' => '<p>Flights lift off shortly after dawn, when the air is stable, from the plains '
                    .'north of the city. The flight itself is around an hour; the whole experience runs to '
                    .'four including a very early pickup, inflation, landing and breakfast afterwards.</p>'
                    .'<h2>Worth knowing</h2><p>Ballooning is weather-dependent and cancellations are common '
                    .'in winter and on windy days — book it early in your trip so there is room to '
                    .'reschedule. You see desert, palm groves and Berber villages rather than the Medina '
                    .'itself, which is a restricted airspace.</p>',
                'included' => ['Hotel pickup around 05:00', 'Balloon flight', 'Breakfast in a Berber tent', 'Flight certificate'],
                'excluded' => ['Gratuities', 'Private flight upgrade'],
                'luxury' => true, 'romantic' => true, 'featured' => true, 'min_age' => 6,
            ],
            [
                'slug' => 'medina-walking-tour',
                'title' => 'Medina & Souks Guided Walking Tour',
                'category' => 'medina-walks',
                'location' => 'medina',
                'price' => 25, 'duration' => 180, 'difficulty' => 'easy',
                'summary' => 'Three hours through the souks with a local guide — the fastest way to stop feeling lost.',
                'body' => '<p>The Medina is genuinely confusing, and a good guide on the first morning pays '
                    .'for itself for the rest of the trip. A standard route covers the main souks, the '
                    .'tanners\' or dyers\' quarter, a fondouk or two and the area around Ben Youssef, with '
                    .'the trades explained as you pass them.</p>'
                    .'<h2>A note on shopping stops</h2><p>Some tours are structured around commission-paying '
                    .'shops. Ask directly before booking how many retail stops there are; a guide who says '
                    .'"none unless you ask" is the one to take.</p>',
                'included' => ['Licensed local guide', 'Souk and fondouk visits', 'Orientation map'],
                'excluded' => ['Monument entry fees', 'Food and drink', 'Gratuities'],
                'family' => true, 'featured' => true,
            ],
            [
                'slug' => 'camel-ride-palmeraie',
                'title' => 'Camel Ride in the Palmeraie',
                'category' => 'camel-riding',
                'location' => 'palmeraie',
                'price' => 25, 'duration' => 120, 'difficulty' => 'easy',
                'summary' => 'A short dromedary ride through the palm groves on the edge of the city.',
                'body' => '<p>An hour or so on a dromedary through the Palmeraie, the palm grove north-east '
                    .'of Marrakech, usually with a tea stop. It is a gentle, family-friendly introduction '
                    .'rather than an expedition — the groves are interspersed with hotels and roads, and you '
                    .'are never far from the city.</p>'
                    .'<h2>Animal welfare</h2><p>Standards vary considerably. Look for operators whose animals '
                    .'are in good condition, have shade and water at the base, and are not carrying riders '
                    .'continuously through the middle of the day. It is reasonable to walk away if what you '
                    .'find does not look right.</p>',
                'included' => ['Camel ride with a handler', 'Mint tea', 'Hotel transfers'],
                'excluded' => ['Gratuities', 'Photos taken by handlers'],
                'family' => true, 'min_age' => 5,
            ],
            [
                'slug' => 'street-food-tour',
                'title' => 'Marrakech Street Food Tour',
                'category' => 'food-tours',
                'location' => 'medina',
                'price' => 40, 'duration' => 210, 'difficulty' => 'easy',
                'summary' => 'An evening walk through the stalls and hole-in-the-wall kitchens locals actually use.',
                'body' => '<p>An evening tour of the food the city eats: harira soup, grilled brochettes, '
                    .'maakouda potato cakes, snail broth for the brave, and pastries. A good guide takes you '
                    .'to the small permanent kitchens in the streets around the square rather than only to '
                    .'the numbered stalls on Jemaa el-Fna itself.</p>'
                    .'<h2>Come hungry</h2><p>Expect six to eight stops. Tell the operator about dietary '
                    .'requirements in advance — vegetarian is workable, strict vegan is harder.</p>',
                'included' => ['All food tastings', 'Local guide', 'Bottled water'],
                'excluded' => ['Alcohol', 'Gratuities', 'Transfers'],
                'family' => true,
            ],
            [
                'slug' => 'free-medina-orientation-walk',
                'title' => 'Self-Guided Medina Orientation Walk',
                'category' => 'free-activities',
                'location' => 'medina',
                'price' => 0, 'duration' => 120, 'difficulty' => 'easy', 'free' => true,
                'summary' => 'A free route from Koutoubia to Ben Youssef that gets the map into your head.',
                'body' => '<p>You do not need to pay anything to understand the shape of the Medina. Start at '
                    .'the Koutoubia, walk east into Jemaa el-Fna, take Souk Semmarine north, keep going until '
                    .'you reach Ben Youssef, then loop back down through the Mellah towards Bahia. It is '
                    .'about two hours at a browsing pace.</p>'
                    .'<h2>Why do it first</h2><p>Doing this before any paid tour or monument means you '
                    .'arrive at everything else already knowing roughly where you are, which changes how the '
                    .'rest of the trip feels.</p>',
                'included' => ['Nothing to pay'],
                'excluded' => ['Guide', 'Monument entry'],
                'family' => true,
            ],
            [
                'slug' => 'rooftop-sunset-jemaa-el-fna',
                'title' => 'Sunset over Jemaa el-Fna from a Rooftop',
                'category' => 'rooftop-dining',
                'location' => 'medina',
                'price' => 5, 'duration' => 60, 'difficulty' => 'easy',
                'summary' => 'The best-value hour in Marrakech: a mint tea on a terrace as the square fills.',
                'body' => '<p>The cafés ringing the south and east of Jemaa el-Fna all have roof terraces, '
                    .'and the price of admission is a drink. Arrive about 45 minutes before sunset to get a '
                    .'front-row table and watch the food stalls being wheeled in and assembled, the smoke '
                    .'rising and the crowd thickening.</p>'
                    .'<h2>Which terrace</h2><p>Café de France and Le Grand Balcon have the best-known views; '
                    .'the terraces on the Kasbah side are quieter. Drinks cost several times street prices, '
                    .'which is the deal.</p>',
                'included' => ['Nothing — you pay for what you drink'],
                'excluded' => ['Food', 'Service charge'],
                'family' => true, 'romantic' => true,
            ],
            [
                'slug' => 'carpet-buying-workshop',
                'title' => 'Understanding Moroccan Carpets',
                'category' => 'carpets',
                'location' => 'medina',
                'price' => 30, 'duration' => 120, 'difficulty' => 'easy',
                'summary' => 'Learn to tell a Beni Ourain from a Boucherouite before you spend anything.',
                'body' => '<p>Carpets are the largest purchase most visitors make in Marrakech, and almost '
                    .'nobody arrives able to judge one. A workshop session covers the main regional types — '
                    .'Beni Ourain, Azilal, Boujad, Boucherouite, kilims — along with how to read knot '
                    .'density, tell wool from blended fibre, and spot chemical dye.</p>'
                    .'<h2>Then negotiate</h2><p>Knowing what you are looking at changes the conversation in '
                    .'a shop entirely. Expect to pay for the session; a "free" version is a sales pitch.</p>',
                'included' => ['Workshop session', 'Fibre and dye demonstration', 'Mint tea'],
                'excluded' => ['Any carpet you buy'],
            ],
        ];

        foreach ($activities as $data) {
            $activity = Activity::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => ['en' => $data['title']],
                    'short_description' => ['en' => $data['summary']],
                    'description' => ['en' => $data['body']],
                    'included' => ['en' => $data['included'] ?? []],
                    'excluded' => ['en' => $data['excluded'] ?? []],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['title']),
                    'location_id' => $locations[$data['location']] ?? null,
                    'price_from' => $data['price'],
                    'currency' => 'EUR',
                    'duration_minutes' => $data['duration'],
                    'difficulty' => $data['difficulty'],
                    'minimum_age' => $data['min_age'] ?? null,
                    'is_family_friendly' => $data['family'] ?? false,
                    'is_romantic' => $data['romantic'] ?? false,
                    'is_luxury' => $data['luxury'] ?? false,
                    'is_free' => $data['free'] ?? false,
                    'status' => 'published',
                    'is_featured' => $data['featured'] ?? false,
                    'published_at' => now()->subDays(random_int(5, 90)),
                ],
            );

            if (isset($categories[$data['category']])) {
                $activity->categories()->syncWithoutDetaching([
                    $categories[$data['category']] => ['is_primary' => true],
                ]);
            }
        }
    }
}
