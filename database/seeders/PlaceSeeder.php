<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Places\Models\Place;
use App\Support\PlaceholderImage;
use Illuminate\Database\Seeder;

/**
 * Real Marrakech attractions with genuine coordinates and descriptions.
 *
 * A deliberate note on prices: admission figures below are indicative starting values
 * for editors, not verified facts. Moroccan monument pricing changes without notice, so
 * `price_checked_at` and `verified_at` are left null — the page then shows the price
 * without claiming anyone confirmed it. Filling those dates in is an editorial act, and
 * a seeder is not entitled to perform it (master prompt §27).
 *
 * Ratings and review counts are likewise left null: the platform never invents social
 * proof (§12).
 */
class PlaceSeeder extends Seeder
{
    public function run(): void
    {
        $medina = Location::where('slug', 'medina')->first();
        $kasbah = Location::where('slug', 'kasbah')->first();
        $gueliz = Location::where('slug', 'gueliz')->first();
        $mellah = Location::where('slug', 'mellah')->first();
        $agdal = Location::where('slug', 'agdal')->first();

        $historical = Category::where('slug', 'historical-sites')->first();
        $museums = Category::where('slug', 'museums')->first();
        $medinaWalks = Category::where('slug', 'medina-walks')->first();

        $places = [
            [
                'slug' => 'jemaa-el-fna',
                'title' => 'Jemaa el-Fna',
                'type' => 'square',
                'location' => $medina,
                'category' => $medinaWalks,
                'lat' => 31.6258, 'lng' => -7.9891,
                'price' => 0, 'free' => true, 'duration' => 90,
                'summary' => 'The great square at the heart of the Medina — a food market, a stage and the '
                    .'orientation point for the whole city.',
                'body' => '<p>Jemaa el-Fna is the reason most people remember Marrakech. By day it is a '
                    .'relatively ordinary open space with orange-juice carts and a few snake charmers. From '
                    .'about an hour before sunset it fills: food stalls are wheeled in and assembled, '
                    .'storytellers and Gnaoua musicians draw circles of listeners, and the square becomes '
                    .'genuinely crowded.</p>'
                    .'<h2>What to expect</h2><p>It is a working square, not a museum piece, and it is '
                    .'insistent. Anyone who photographs a performer, a monkey or a snake will be asked for '
                    .'money, and the expectation is legitimate — agree an amount first or do not take the '
                    .'photograph. Food stalls are numbered and touts compete hard for your attention.</p>'
                    .'<h2>Practical advice</h2><p>The rooftop cafés on the south and east sides charge a few '
                    .'dirhams more for a mint tea and are worth it for the view over the square at dusk. '
                    .'UNESCO inscribed the square on its list of the Intangible Cultural Heritage of Humanity '
                    .'in 2001, a category it helped create.</p>',
                'tips' => '<ul><li>Come twice: once in daylight to orient yourself, once after sunset.</li>'
                    .'<li>Eat at a stall with Moroccan customers rather than the one shouting loudest.</li>'
                    .'<li>Keep bags in front of you — it is not dangerous, but it is very crowded.</li></ul>',
                'featured' => true,
            ],
            [
                'slug' => 'bahia-palace',
                'title' => 'Bahia Palace',
                'type' => 'palace',
                'location' => $medina,
                'category' => $historical,
                'lat' => 31.6218, 'lng' => -7.9830,
                'price' => 100, 'duration' => 60,
                'summary' => 'A late 19th-century palace built for a grand vizier, and the best place in the '
                    .'city to see Moroccan craftsmanship intact.',
                'body' => '<p>Bahia Palace was built in the 1860s and extended in the 1890s for Si Moussa and '
                    .'later his son Ba Ahmed, grand viziers to the sultan. The name means "brilliance". It '
                    .'was designed to be the finest palace of its time, and it sprawls: around 150 rooms '
                    .'across eight hectares, arranged around courtyards rather than along axes.</p>'
                    .'<h2>What to look for</h2><p>The point of Bahia is the surface work — carved cedar '
                    .'ceilings, painted in tempera; zellij tilework; and carved stucco. The Grand Courtyard '
                    .'of Italian Carrara marble and the petit riad garden are the two spaces most visitors '
                    .'photograph. Rooms are largely unfurnished, which makes the decoration easier to read.</p>',
                'tips' => '<ul><li>Arrive at opening or in the last hour; midday coach groups fill the '
                    .'courtyards.</li><li>Allow an hour. It is bigger than it looks from the entrance.</li>'
                    .'<li>Combine with El Badi and the Saadian Tombs — all three are within a short walk.</li></ul>',
                'featured' => true,
            ],
            [
                'slug' => 'el-badi-palace',
                'title' => 'El Badi Palace',
                'type' => 'palace',
                'location' => $kasbah,
                'category' => $historical,
                'lat' => 31.6178, 'lng' => -7.9866,
                'price' => 100, 'duration' => 60,
                'summary' => 'The ruins of a 16th-century Saadian palace, stripped to its earth walls and '
                    .'sunken gardens — and full of storks.',
                'body' => '<p>Ahmad al-Mansur began El Badi in 1578, paid for with the ransom from the Battle '
                    .'of the Three Kings and financed further by Saharan gold. It was faced with Italian '
                    .'marble, gold and onyx. Roughly a century later, Sultan Moulay Ismail stripped it to '
                    .'furnish his new capital at Meknes, and what remains is the skeleton.</p>'
                    .'<h2>Why go</h2><p>The scale is the attraction: an enormous rectangular courtyard with '
                    .'sunken orange groves and vast empty pools, ringed by pisé walls that storks nest on. '
                    .'It is the opposite experience to Bahia — no decoration at all, just volume. Climb the '
                    .'terrace for a view over the Kasbah towards the Atlas.</p>',
                'tips' => '<ul><li>Less shade than anywhere else on the standard circuit — bring water and a '
                    .'hat.</li><li>The Koutoubia minbar is displayed here in a separate pavilion.</li></ul>',
                'featured' => true,
            ],
            [
                'slug' => 'koutoubia-mosque',
                'title' => 'Koutoubia Mosque',
                'type' => 'mosque',
                'location' => $medina,
                'category' => $historical,
                'lat' => 31.6237, 'lng' => -7.9934,
                'price' => 0, 'free' => true, 'duration' => 30,
                'summary' => 'The 12th-century minaret that sets the skyline — and the template for the '
                    .'Giralda in Seville.',
                'body' => '<p>The Koutoubia is the largest mosque in Marrakech and its minaret, around 77 '
                    .'metres tall, is the tallest structure in the city by local ordinance. It was completed '
                    .'under the Almohad caliph Yaqub al-Mansur in the late 12th century. The same builders '
                    .'and proportions produced the Giralda in Seville and the Hassan Tower in Rabat.</p>'
                    .'<h2>Visiting</h2><p>The mosque itself is not open to non-Muslims. What you can do — and '
                    .'should — is walk the gardens on its north and west sides, which are free, planted with '
                    .'roses and orange trees, and the best place in the city to watch the minaret change '
                    .'colour at sunset.</p>',
                'tips' => '<ul><li>Free, open and pleasant at any hour; the gardens are lit at night.</li>'
                    .'<li>Look for the remains of the first, slightly misaligned mosque beside it.</li></ul>',
            ],
            [
                'slug' => 'majorelle-garden',
                'title' => 'Jardin Majorelle',
                'type' => 'garden',
                'location' => $gueliz,
                'category' => null,
                'lat' => 31.6417, 'lng' => -8.0033,
                'price' => 160, 'duration' => 75,
                'summary' => 'The cobalt-blue garden made by Jacques Majorelle and later saved by Yves Saint '
                    .'Laurent and Pierre Bergé.',
                'body' => '<p>The painter Jacques Majorelle began this garden in 1923 and spent forty years '
                    .'on it, planting cacti, bamboo and palms around a studio he painted in the intense '
                    .'ultramarine now known as Majorelle blue. It opened to the public in 1947. Yves Saint '
                    .'Laurent and Pierre Bergé bought it in 1980, when it was under threat of development, '
                    .'and restored it.</p>'
                    .'<h2>What is included</h2><p>The garden and the Berber Museum are separate tickets from '
                    .'the Yves Saint Laurent Museum next door, though they are often bought together. The '
                    .'garden is compact — under an hour of walking — and extremely popular.</p>',
                'tips' => '<ul><li>Book online in advance; entry is by timed slot and queues are long.</li>'
                    .'<li>First slot of the day is the only realistic chance of a photograph without '
                    .'crowds.</li><li>It is in Gueliz, not the Medina — allow taxi time.</li></ul>',
                'featured' => true,
            ],
            [
                'slug' => 'ben-youssef-madrasa',
                'title' => 'Ben Youssef Madrasa',
                'type' => 'madrasa',
                'location' => $medina,
                'category' => $historical,
                'lat' => 31.6321, 'lng' => -7.9866,
                'price' => 100, 'duration' => 60,
                'summary' => 'A 16th-century Quranic college whose central courtyard is the finest interior '
                    .'in Marrakech.',
                'body' => '<p>Founded in the 14th century and rebuilt on a far grander scale by the Saadian '
                    .'sultan Abdallah al-Ghalib in the 1560s, Ben Youssef was the largest Islamic college in '
                    .'Morocco, housing hundreds of students in small cells around the upper floors. It closed '
                    .'as a school in 1960 and reopened after a long restoration in 2022.</p>'
                    .'<h2>What to look for</h2><p>The central courtyard, with its shallow marble basin, '
                    .'carved cedar, stucco and zellij, is the reason to come. Then go upstairs: the student '
                    .'cells are tiny, austere and completely undecorated, which puts the courtyard in '
                    .'context.</p>',
                'tips' => '<ul><li>Go early. The courtyard is small and fills quickly.</li>'
                    .'<li>Combine with the Musée de Marrakech and Almoravid Koubba, both a minute away.</li></ul>',
                'featured' => true,
            ],
            [
                'slug' => 'saadian-tombs',
                'title' => 'Saadian Tombs',
                'type' => 'monument',
                'location' => $kasbah,
                'category' => $historical,
                'lat' => 31.6172, 'lng' => -7.9891,
                'price' => 100, 'duration' => 40,
                'summary' => 'A sealed Saadian necropolis, walled up for two centuries and rediscovered in 1917.',
                'body' => '<p>These tombs hold around sixty members of the Saadian dynasty, including Ahmad '
                    .'al-Mansur. Moulay Ismail, who destroyed El Badi, chose not to desecrate the graves and '
                    .'instead had the complex walled off. It stayed sealed until a French aerial survey in '
                    .'1917 revealed it.</p>'
                    .'<h2>The Chamber of Twelve Columns</h2><p>The central mausoleum, with its Carrara marble '
                    .'columns and honeycomb muqarnas vault, is exceptional — and viewed from a doorway, in a '
                    .'queue. The garden graves outside are simpler and often more affecting.</p>',
                'tips' => '<ul><li>The site is small and the queue for the main chamber is the whole '
                    .'visit — go at opening.</li></ul>',
            ],
            [
                'slug' => 'le-jardin-secret',
                'title' => 'Le Jardin Secret',
                'type' => 'garden',
                'location' => $medina,
                'category' => null,
                'lat' => 31.6304, 'lng' => -7.9887,
                'price' => 100, 'duration' => 60,
                'summary' => 'A restored riad garden in the middle of the souks, with a tower worth climbing.',
                'body' => '<p>Le Jardin Secret occupies the site of a 19th-century palace complex, restored '
                    .'and opened in 2016. It holds two gardens: an Islamic char bagh divided into four '
                    .'quadrants by water channels, and an exotic garden of species from elsewhere.</p>'
                    .'<h2>Why it works</h2><p>It is quiet, in the middle of the noisiest part of the Medina, '
                    .'and the original hydraulic system that feeds it from the Atlas khettara network is '
                    .'explained clearly. The tower costs extra and gives a rooftop view across the souks.</p>',
                'tips' => '<ul><li>The café is calm and a good place to regroup mid-souk.</li></ul>',
            ],
            [
                'slug' => 'souk-semmarine',
                'title' => 'Souk Semmarine',
                'type' => 'souk',
                'location' => $medina,
                'category' => $medinaWalks,
                'lat' => 31.6280, 'lng' => -7.9880,
                'price' => 0, 'free' => true, 'duration' => 120,
                'summary' => 'The main covered artery of the souks, running north from Jemaa el-Fna.',
                'body' => '<p>Souk Semmarine is the widest and busiest of the covered markets, running north '
                    .'from the top of Jemaa el-Fna under slatted roofs that throw striped light across the '
                    .'stalls. It is the spine: the specialist souks — Smata for slippers, Cherratine for '
                    .'leather, Haddadine for ironwork, Sebbaghine for dyers — branch off it.</p>'
                    .'<h2>On haggling</h2><p>Prices are not fixed and the first number is an opening '
                    .'position, usually well above what the seller expects. Decide what the item is worth to '
                    .'you, offer well below it, and be willing to walk away pleasantly. Walking away is a '
                    .'normal part of the exchange, not an insult.</p>',
                'tips' => '<ul><li>Note the nearest landmark when you enter — GPS is unreliable under the '
                    .'roofs.</li><li>Shops near the square charge most; two minutes deeper is cheaper.</li></ul>',
            ],
            [
                'slug' => 'maison-de-la-photographie',
                'title' => 'Maison de la Photographie',
                'type' => 'museum',
                'location' => $medina,
                'category' => $museums,
                'lat' => 31.6335, 'lng' => -7.9856,
                'price' => 60, 'duration' => 60,
                'summary' => 'Moroccan photography from 1870 to 1960, in a restored fondouk with a rooftop café.',
                'body' => '<p>A private collection of several thousand photographs, glass negatives and '
                    .'postcards documenting Morocco from the 1870s to the 1960s, displayed across three '
                    .'floors of a restored merchants\' house near Ben Youssef.</p>'
                    .'<h2>Why it is worth an hour</h2><p>The material is genuinely interesting — early '
                    .'portraits of Berber communities in the Atlas, and a 1957 colour documentary about the '
                    .'High Atlas shown upstairs. The rooftop terrace café has one of the better Medina views '
                    .'and is open to ticket holders.</p>',
            ],
            [
                'slug' => 'dar-si-said',
                'title' => 'Dar Si Said Museum',
                'type' => 'museum',
                'location' => $medina,
                'category' => $museums,
                'lat' => 31.6231, 'lng' => -7.9840,
                'price' => 30, 'duration' => 50,
                'summary' => 'The national museum of weaving and carpets, in the palace next door to Bahia.',
                'body' => '<p>Dar Si Said was built for the brother of Ba Ahmed, the vizier behind Bahia '
                    .'Palace, and is now the National Museum of Weaving and Carpets. The building itself — '
                    .'quieter and more domestic in scale than Bahia — is half the appeal.</p>'
                    .'<h2>The collection</h2><p>Carpets and textiles from across Morocco, organised by '
                    .'region, with enough explanation to make the differences between Middle Atlas, High '
                    .'Atlas and Saharan weaving legible. Useful before buying anything in the souks.</p>',
            ],
            [
                'slug' => 'mellah-spice-market',
                'title' => 'Mellah Spice Market',
                'type' => 'souk',
                'location' => $mellah,
                'category' => null,
                'lat' => 31.6203, 'lng' => -7.9818,
                'price' => 0, 'free' => true, 'duration' => 45,
                'summary' => 'The spice and herb market of the old Jewish quarter — smaller, cheaper and far '
                    .'less touristed than the main souks.',
                'body' => '<p>The covered market in the Mellah sells spices, dried herbs, preserved lemons '
                    .'and olives largely to people cooking dinner rather than to visitors, which makes both '
                    .'the prices and the atmosphere noticeably different from Souk Semmarine.</p>'
                    .'<h2>Nearby</h2><p>The Lazama Synagogue and the Miâara Jewish cemetery are a short walk '
                    .'away, as is Bahia Palace.</p>',
            ],
            [
                'slug' => 'menara-gardens',
                'title' => 'Menara Gardens',
                'type' => 'garden',
                'location' => $agdal,
                'category' => null,
                'lat' => 31.6136, 'lng' => -8.0203,
                'price' => 0, 'free' => true, 'duration' => 45,
                'summary' => 'A 12th-century olive grove around a reflecting basin, with the Atlas behind it.',
                'body' => '<p>Laid out by the Almohads in the 12th century as an agricultural estate, the '
                    .'Menara is essentially a very large olive grove around a rectangular irrigation basin, '
                    .'fed from the Atlas through underground channels. The pavilion at the water\'s edge is '
                    .'19th century.</p>'
                    .'<h2>Realistic expectations</h2><p>It is a park, not a designed ornamental garden, and '
                    .'it is where Marrakchis come to sit rather than a headline attraction. On a clear day '
                    .'the reflection of the snow-covered Atlas in the basin is the photograph everyone comes '
                    .'for; on a hazy day there is not much to see.</p>',
            ],
        ];

        foreach ($places as $data) {
            $place = Place::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'title' => ['en' => $data['title']],
                    'short_description' => ['en' => $data['summary']],
                    'description' => ['en' => $data['body']],
                    'history' => ['en' => $data['history'] ?? null],
                    'visitor_tips' => ['en' => $data['tips'] ?? null],
                    'featured_image' => PlaceholderImage::make($data['slug'], $data['title']),
                    'place_type' => $data['type'],
                    'location_id' => $data['location']?->id,
                    'latitude' => $data['lat'],
                    'longitude' => $data['lng'],
                    'admission_price' => $data['price'],
                    'admission_currency' => 'MAD',
                    'suggested_duration_minutes' => $data['duration'],
                    'is_free' => $data['free'] ?? false,
                    'is_family_friendly' => true,
                    'status' => 'published',
                    'is_featured' => $data['featured'] ?? false,
                    'published_at' => now()->subDays(random_int(10, 120)),
                ],
            );

            if ($data['category'] ?? null) {
                $place->categories()->syncWithoutDetaching([$data['category']->id => ['is_primary' => true]]);
            }
        }
    }
}
