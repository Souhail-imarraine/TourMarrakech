<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Blog\Models\Author;
use App\Domain\Blog\Models\Post;
use App\Domain\Blog\Models\PostCategory;
use App\Domain\Shared\Models\Faq;
use App\Support\PlaceholderImage;
use Illuminate\Database\Seeder;

/**
 * The pillar-and-cluster content structure of master prompt §41.
 *
 * One pillar (the Marrakech Travel Guide) with supporting articles that answer a single
 * question each and link back to it. Bodies use real headings so the table of contents,
 * reading time and Article schema all have genuine material to work from.
 */
class BlogSeeder extends Seeder
{
    public function run(): void
    {
        $author = Author::updateOrCreate(
            ['slug' => 'editorial-team'],
            [
                'name' => 'Marrakech Discovery Editorial',
                'role' => 'Editorial team',
                'bio' => ['en' => 'Our editors research on the ground in Marrakech and re-check prices, '
                    .'opening hours and transport details before each update.'],
                'credentials' => ['en' => 'Reporting from Marrakech since the site launched.'],
                'is_active' => true,
            ],
        );

        $categories = PostCategory::pluck('id', 'slug');

        $pillar = $this->createPost([
            'slug' => 'marrakech-travel-guide',
            'category' => 'guides',
            'title' => 'Marrakech Travel Guide: Everything You Need to Know',
            'excerpt' => 'A complete, practical guide to visiting Marrakech — when to go, how long to stay, '
                .'where to base yourself, how to get around and what things actually cost.',
            'is_pillar' => true,
            'featured' => true,
            'body' => '<p>Marrakech rewards a small amount of preparation more than almost any city its '
                .'size. The Medina is genuinely disorienting, prices are negotiable in ways visitors are '
                .'rarely used to, and the difference between a good first day and a bad one usually comes '
                .'down to knowing three or four things in advance. This guide covers them.</p>'
                .'<h2>How long you need</h2><p>Three full days is the sweet spot. Two is enough for the '
                .'headline monuments and one evening on Jemaa el-Fna. Three lets you add a half-day trip and '
                .'an unhurried afternoon. Beyond five, most people start taking day trips to the Atlas or '
                .'the coast, which is a good reason to stay longer.</p>'
                .'<h2>When to go</h2><p>Spring (March to May) and autumn (September to November) are the '
                .'comfortable months. July and August regularly exceed 40°C, which does not merely make '
                .'sightseeing unpleasant — it makes it impractical between about 12:00 and 17:00. Winter is '
                .'mild, sunny and busy, with genuinely cold nights.</p>'
                .'<h2>Where to stay</h2><p>Inside the Medina if you want to walk everywhere and do not mind '
                .'noise; Gueliz or Hivernage if you want space, a pool and a taxi rank. Neither is wrong, '
                .'but they produce very different trips.</p>'
                .'<h2>Money and haggling</h2><p>The dirham is a closed currency: you cannot buy it before '
                .'you arrive, and you should spend or convert it before you leave. Cash still runs the '
                .'Medina. In the souks the first price is an opening position — decide what an item is '
                .'worth to you, offer well below that, and stay friendly. Walking away is normal.</p>'
                .'<h2>Getting around</h2><p>The Medina is walkable and mostly car-free. Petits taxis are '
                .'metered by law; ask for the meter, and if the driver refuses, agree a price before '
                .'getting in. Between the Medina and Gueliz is a short, cheap ride.</p>'
                .'<h2>Staying comfortable</h2><p>Dress is a matter of respect rather than rules: shoulders '
                .'and knees covered is appreciated, especially in the Medina. Carry water, take a break in '
                .'the early afternoon the way the city does, and accept that you will get lost in the souks. '
                .'That part is unavoidable and, after the first time, quite enjoyable.</p>',
            'author' => $author,
            'categories' => $categories,
            'faqs' => [
                ['Is Marrakech safe for tourists?',
                    'Marrakech is generally safe, and violent crime against visitors is rare. The common '
                    .'problems are persistent touting, unofficial "guides" who attach themselves to you in '
                    .'the souks, and overcharging. A polite, firm "no thank you" and continuing to walk '
                    .'resolves most of it.'],
                ['How many days do you need in Marrakech?',
                    'Three full days suits most first-time visitors: two for the Medina and its monuments, '
                    .'and one for a day trip to the Atlas, Agafay or Essaouira.'],
                ['Do I need to speak French or Arabic?',
                    'No. Darija (Moroccan Arabic) and French are the working languages, but English is '
                    .'widely spoken in tourism. A few words of either is appreciated.'],
            ],
        ]);

        $supporting = [
            [
                'slug' => 'best-time-to-visit-marrakech',
                'category' => 'travel-tips',
                'title' => 'Best Time to Visit Marrakech (Month by Month)',
                'excerpt' => 'Spring and autumn are the comfortable months. Here is what each season '
                    .'actually feels like, and when to avoid the middle of the day entirely.',
                'body' => '<p>Marrakech has a hot semi-arid climate: reliably sunny, very hot in summer, '
                    .'and colder at night in winter than most visitors expect.</p>'
                    .'<h2>Spring: March to May</h2><p>The best window. Daytime temperatures in the low to '
                    .'mid-20s°C, gardens in flower and the Atlas still holding snow. It is also busy, and '
                    .'Easter week fills riads months ahead.</p>'
                    .'<h2>Summer: June to August</h2><p>Regularly above 40°C. The city adapts by shutting '
                    .'down in the afternoon, and you should too: sightsee early, rest from midday, and go '
                    .'out again after 17:00. Prices drop sharply, and a pool stops being a luxury.</p>'
                    .'<h2>Autumn: September to November</h2><p>The second good window. September is still '
                    .'hot; October and November are close to ideal, with warm days and cool evenings.</p>'
                    .'<h2>Winter: December to February</h2><p>Sunny days around 18–20°C and nights that can '
                    .'fall near freezing. Riads are built to stay cool, which in January means cold — check '
                    .'that yours has heating. Christmas and New Year are peak-priced.</p>'
                    .'<h2>Ramadan</h2><p>Ramadan moves through the calendar. The city is quieter by day, '
                    .'many restaurants close until sunset, and the atmosphere after iftar is memorable. It '
                    .'is a rewarding time to visit if you plan around it.</p>',
                'faqs' => [
                    ['What is the hottest month in Marrakech?',
                        'July and August, when daytime highs regularly pass 40°C. Sightseeing is best '
                        .'limited to early morning and evening.'],
                    ['Does it rain in Marrakech?',
                        'Rarely, and mostly between November and March. Annual rainfall is low, and showers '
                        .'are usually brief.'],
                ],
            ],
            [
                'slug' => 'how-many-days-in-marrakech',
                'category' => 'itineraries',
                'title' => 'How Many Days Do You Need in Marrakech?',
                'excerpt' => 'Two days covers the highlights, three is comfortable, and five lets you add '
                    .'the Atlas or the coast without rushing.',
                'body' => '<p>The honest answer depends on whether you intend to leave the city, but there '
                    .'are clear thresholds.</p>'
                    .'<h2>Two days</h2><p>Enough for Jemaa el-Fna, the souks, Bahia Palace, the Koutoubia '
                    .'and one garden. It will feel brisk, and you will not have an unstructured afternoon.</p>'
                    .'<h2>Three days</h2><p>The sweet spot. Two days in the Medina at a reasonable pace, '
                    .'plus a half-day in Ourika or an evening in Agafay, and time to sit still somewhere.</p>'
                    .'<h2>Five days</h2><p>Lets you add a full day trip — Essaouira, Ouzoud or Ait Ben '
                    .'Haddou — without losing the city itself. This is the length most people wish they had '
                    .'booked.</p>'
                    .'<h2>A week or more</h2><p>Worth it if you want an overnight in the Sahara, which needs '
                    .'three days on its own, or if you plan to slow down considerably.</p>',
                'faqs' => [
                    ['Is one day in Marrakech enough?',
                        'One day is enough to see Jemaa el-Fna, the Koutoubia and one palace. It is a taste '
                        .'rather than a visit.'],
                ],
            ],
            [
                'slug' => 'marrakech-airport-to-medina',
                'category' => 'travel-tips',
                'title' => 'Marrakech Airport to the Medina: All Your Options',
                'excerpt' => 'The airport is under 6km from the Medina. Here is what each way into town '
                    .'involves, and the one thing to agree before you get in a taxi.',
                'body' => '<p>Marrakech Menara Airport sits about 6km south-west of the Medina — a short '
                    .'trip that is very easy to overpay for.</p>'
                    .'<h2>Taxi</h2><p>Airport taxis operate on fixed fares rather than meters, and the rate '
                    .'is higher than a street taxi would charge. Agree the price before the boot opens, not '
                    .'after. Rates are typically posted near the rank — read them first.</p>'
                    .'<h2>Pre-booked transfer</h2><p>Most riads will arrange a driver who meets you with a '
                    .'name board. It usually costs about the same as the airport rank and removes the '
                    .'negotiation entirely — worth it on a first visit or a late arrival, particularly '
                    .'because the driver knows which gate your riad is behind.</p>'
                    .'<h2>Bus</h2><p>The airport bus runs into the city centre for a few dirhams. It is '
                    .'slower and drops you at a distance from most Medina accommodation, but it is the '
                    .'cheapest option by a wide margin.</p>'
                    .'<h2>Getting to the door</h2><p>No vehicle will reach most riads. You will be dropped '
                    .'at the nearest point a car can reach and walked in, sometimes for several minutes. '
                    .'Pack accordingly — wheeled cases and Medina cobbles are a poor combination.</p>',
                'faqs' => [
                    ['How far is Marrakech airport from the Medina?',
                        'About 6km, which is roughly 15 minutes by car outside of peak traffic.'],
                    ['Do airport taxis in Marrakech use meters?',
                        'Generally no — airport journeys run on fixed rates. Agree the fare before you set off.'],
                ],
            ],
            [
                'slug' => 'where-to-stay-in-marrakech',
                'category' => 'where-to-stay',
                'title' => 'Where to Stay in Marrakech: Neighbourhoods Compared',
                'excerpt' => 'Medina, Gueliz, Hivernage or the Palmeraie — each produces a completely '
                    .'different trip. Here is how to pick.',
                'body' => '<p>Where you sleep in Marrakech shapes the holiday more than which hotel you '
                    .'choose. The four realistic options are genuinely different.</p>'
                    .'<h2>The Medina</h2><p>Best for first-time visitors. You walk to everything, stay in a '
                    .'courtyard riad, and are inside the atmosphere rather than commuting to it. The costs '
                    .'are noise, luggage over cobbles, and no vehicle access to the door.</p>'
                    .'<h2>Gueliz</h2><p>The modern centre: pavements, supermarkets, restaurants with wine '
                    .'lists and predictable opening hours. A short taxi from the Medina. Good for repeat '
                    .'visitors and longer stays.</p>'
                    .'<h2>Hivernage</h2><p>Quiet and green, with the larger hotels, full-size pools and '
                    .'spas, still within walking distance of the Medina walls. A sensible compromise for '
                    .'families.</p>'
                    .'<h2>The Palmeraie</h2><p>Resorts in the palm grove, 20 minutes out. Space and quiet, '
                    .'at the cost of a drive every time you want to see anything.</p>'
                    .'<h2>Choosing a riad</h2><p>Ask which gate it is behind, whether there is heating in '
                    .'winter, and whether the room faces the courtyard — courtyard rooms are cooler and '
                    .'louder. Look at photographs of the actual room, not only the courtyard.</p>',
                'faqs' => [
                    ['Is it better to stay in the Medina or Gueliz?',
                        'The Medina for atmosphere and walkability on a first visit; Gueliz for comfort, '
                        .'space and easier logistics on a longer or repeat stay.'],
                    ['What is a riad?',
                        'A traditional house built inward around a central courtyard. Most have fewer than '
                        .'a dozen rooms and a roof terrace.'],
                ],
            ],
            [
                'slug' => 'marrakech-medina-guide',
                'category' => 'guides',
                'title' => 'Marrakech Medina Guide: How to Navigate the Old City',
                'excerpt' => 'The Medina is designed to be confusing. A few landmarks and one habit make it '
                    .'manageable from day one.',
                'body' => '<p>The Medina is a walled, largely car-free old city of narrow derbs that do not '
                    .'follow a grid and are frequently unsigned. Getting lost is not a failure of '
                    .'preparation; it is how the place works.</p>'
                    .'<h2>Use gates, not street names</h2><p>Taxi drivers and locals navigate by the gates — '
                    .'Bab Doukkala, Bab Agnaou, Bab Laksour — and by major landmarks. Learn the gate nearest '
                    .'your riad and it will get you home from anywhere.</p>'
                    .'<h2>The main axis</h2><p>Jemaa el-Fna at the south, Souk Semmarine running north from '
                    .'it, and Ben Youssef at the top. Almost everything in the souks hangs off that line. '
                    .'Walk it once deliberately on your first morning.</p>'
                    .'<h2>Unofficial guides</h2><p>People will offer directions and then request payment, or '
                    .'tell you a route is closed and steer you towards a shop. Both are common. Decline '
                    .'clearly and keep walking; if you do accept help, agree an amount first.</p>'
                    .'<h2>Motorbikes</h2><p>Scooters use the same alleys as pedestrians, fast and from both '
                    .'directions. Walk to one side and listen — it is the single most likely way to get hurt '
                    .'here.</p>',
                'faqs' => [
                    ['Is Google Maps reliable in the Medina?',
                        'Partly. It knows the main routes but not many of the covered or unnamed alleys, and '
                        .'GPS drifts under the souk roofs. Use it for direction, not turn-by-turn.'],
                ],
            ],
            [
                'slug' => 'marrakech-3-day-itinerary',
                'category' => 'itineraries',
                'title' => 'The Perfect 3 Days in Marrakech: A Complete Itinerary',
                'excerpt' => 'A tested three-day plan that front-loads the Medina, keeps the hottest hours '
                    .'free and leaves the third day for the desert or the mountains.',
                'featured' => true,
                'body' => '<p>This plan assumes you are staying in the Medina and want to see the city '
                    .'properly without spending the entire time walking.</p>'
                    .'<h2>Day 1: The Medina and the square</h2><p>Start early at the Koutoubia gardens, then '
                    .'walk to Bahia Palace before the coach groups. Lunch near Rahba Kedima. Spend the '
                    .'afternoon in the souks with no particular objective. Be on a rooftop overlooking Jemaa '
                    .'el-Fna 45 minutes before sunset, then eat at the stalls.</p>'
                    .'<h2>Day 2: Monuments and gardens</h2><p>Ben Youssef Madrasa at opening, then the '
                    .'Musée de Marrakech next door. Cross to the Kasbah for El Badi and the Saadian Tombs. '
                    .'Take a taxi to Jardin Majorelle in the late afternoon with a pre-booked slot, and '
                    .'stay in Gueliz for dinner.</p>'
                    .'<h2>Day 3: Get out of the city</h2><p>Either a half-day in the Ourika Valley, or an '
                    .'afternoon and evening in Agafay for sunset and dinner. Both are close enough to leave '
                    .'the morning free — use it for a hammam, which is the correct way to end three days of '
                    .'walking.</p>'
                    .'<h2>If you have a fourth day</h2><p>Essaouira on the coast, or Ouzoud waterfalls. '
                    .'Both are long days; neither is a half-day.</p>',
                'faqs' => [
                    ['Can you see Marrakech in 3 days?',
                        'Yes. Three days covers the Medina, the main monuments and one trip outside the '
                        .'city at a comfortable pace.'],
                ],
            ],
            [
                'slug' => 'best-day-trips-from-marrakech',
                'category' => 'things-to-do',
                'title' => 'Best Day Trips from Marrakech',
                'excerpt' => 'Six trips out of the city, with honest travel times — including which ones '
                    .'are worth the early start and which are not.',
                'body' => '<p>Marrakech is a good base: mountains, desert, waterfalls and the Atlantic are '
                    .'all reachable in a day, though some more comfortably than others.</p>'
                    .'<h2>Ourika Valley — 35km</h2><p>The easiest escape. Half a day, riverside restaurants '
                    .'and a waterfall scramble. Best value for the time invested.</p>'
                    .'<h2>Agafay Desert — 40km</h2><p>Stone desert rather than dunes, best in the late '
                    .'afternoon and evening. Sunset, dinner and an enormous sky, 40 minutes out.</p>'
                    .'<h2>Atlas Mountains — 65km</h2><p>The Three Valleys circuit. A long drive for moderate '
                    .'walking, redeemed entirely by the landscape.</p>'
                    .'<h2>Ouzoud Waterfalls — 150km</h2><p>Three hours each way to Morocco\'s highest '
                    .'falls. Steep descent, boats at the base, wild macaques in the olive groves.</p>'
                    .'<h2>Essaouira — 175km</h2><p>Two and a half hours to the Atlantic. Ramparts, a '
                    .'fishing port and wind. Many people wish they had stayed the night.</p>'
                    .'<h2>Ait Ben Haddou — 190km</h2><p>The most spectacular drive and the longest day: '
                    .'roughly eight hours in the vehicle. Genuinely better as an overnight.</p>',
                'faqs' => [
                    ['Can you visit the Sahara from Marrakech in a day?',
                        'No. The Sahara dunes at Merzouga are around nine hours away by road; a minimum of '
                        .'two nights is needed. Agafay is the day-trip alternative, but it is a stone '
                        .'desert with no dunes.'],
                ],
            ],
            [
                'slug' => 'marrakech-food-guide',
                'category' => 'food-drink',
                'title' => 'Marrakech Food Guide: What to Eat and Where',
                'excerpt' => 'Tagine, tanjia, harira and the difference between them — plus how to pick a '
                    .'stall on Jemaa el-Fna without being fleeced.',
                'body' => '<p>Moroccan food is regional, and Marrakech has dishes that are genuinely local '
                    .'rather than national.</p>'
                    .'<h2>Tanjia, the Marrakchi dish</h2><p>Not to be confused with tagine. Tanjia is beef '
                    .'or lamb sealed in an urn-shaped clay pot with preserved lemon, cumin and smen, and '
                    .'cooked slowly in the ashes of a hammam furnace. Traditionally a bachelors\' dish, and '
                    .'still the thing to order that you cannot easily get elsewhere.</p>'
                    .'<h2>Tagine and couscous</h2><p>Tagine is both the conical pot and the stew cooked in '
                    .'it — chicken with preserved lemon and olives, or lamb with prunes and almonds. '
                    .'Couscous is traditionally a Friday dish; a place serving it every day is cooking for '
                    .'visitors.</p>'
                    .'<h2>Harira and breakfast</h2><p>Harira is a tomato, lentil and chickpea soup eaten '
                    .'year-round and especially to break the fast in Ramadan. Mornings mean msemen and '
                    .'baghrir pancakes with honey and butter.</p>'
                    .'<h2>Eating on Jemaa el-Fna</h2><p>Choose a stall where Moroccans are eating, confirm '
                    .'prices before ordering, and send back anything you did not ask for — unrequested '
                    .'bread and sides get added to the bill.</p>'
                    .'<h2>Water and mint tea</h2><p>Drink bottled water. Mint tea arrives very sweet by '
                    .'default; ask for it with less sugar if you prefer.</p>',
                'faqs' => [
                    ['What is the difference between tagine and tanjia?',
                        'A tagine is cooked in a conical earthenware pot over heat and is common across '
                        .'Morocco. Tanjia is specific to Marrakech: meat sealed in an urn and cooked slowly '
                        .'in the embers of a hammam furnace.'],
                    ['Is street food in Marrakech safe to eat?',
                        'Generally yes at busy stalls with high turnover. Choose places where the food is '
                        .'cooked in front of you and locals are eating.'],
                ],
            ],
        ];

        foreach ($supporting as $data) {
            $this->createPost([
                ...$data,
                'author' => $author,
                'categories' => $categories,
                'pillar_id' => $pillar->id,
            ]);
        }
    }

    private function createPost(array $data): Post
    {
        $post = Post::updateOrCreate(
            ['slug' => $data['slug']],
            [
                'post_category_id' => $data['categories'][$data['category']] ?? $data['categories']->first(),
                'author_id' => $data['author']->id,
                'title' => ['en' => $data['title']],
                'excerpt' => ['en' => $data['excerpt']],
                'body' => ['en' => $data['body']],
                'featured_image' => PlaceholderImage::make($data['slug'], $data['title']),
                'featured_image_alt' => $data['title'],
                'is_pillar' => $data['is_pillar'] ?? false,
                'pillar_id' => $data['pillar_id'] ?? null,
                'reviewed_by' => 'Marrakech Discovery Editorial',
                'status' => 'published',
                'is_featured' => $data['featured'] ?? false,
                'published_at' => now()->subDays(random_int(3, 100)),
                'content_updated_at' => now()->subDays(random_int(0, 20)),
            ],
        );

        $post->faqs()->delete();

        foreach ($data['faqs'] ?? [] as $position => [$question, $answer]) {
            $post->faqs()->save(new Faq([
                'question' => ['en' => $question],
                'answer' => ['en' => $answer],
                'position' => $position,
            ]));
        }

        return $post;
    }
}
