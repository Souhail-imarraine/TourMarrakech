<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Places\Models\Place;
use App\Domain\Seo\Models\Redirect;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The SEO guarantees the platform makes (master prompt §12, §25, §33).
 *
 * These are the assertions worth having: metadata gaps and invalid structured data are
 * silent failures that only show up in search rankings weeks later.
 */
class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_page_type_has_a_title_description_and_canonical(): void
    {
        $place = Place::query()->published()->first();

        foreach (['/', '/things-to-do', '/places', '/blog', $place->url()] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertMatchesRegularExpression('#<title>.{10,}</title>#', $html, "Missing title on {$url}");
            $this->assertMatchesRegularExpression('#<meta name="description" content=".{20,}"#', $html, "Missing description on {$url}");
            $this->assertMatchesRegularExpression('#<link rel="canonical" href="http.+?"#', $html, "Missing canonical on {$url}");
            $this->assertStringContainsString('property="og:title"', $html, "Missing Open Graph on {$url}");
            $this->assertStringContainsString('name="twitter:card"', $html, "Missing Twitter card on {$url}");
        }
    }

    public function test_json_ld_is_valid_and_typed_per_content_type(): void
    {
        $expectations = [
            '/' => ['Organization', 'WebSite'],
            '/things-to-do' => ['BreadcrumbList', 'ItemList'],
            '/places/bahia-palace' => ['TouristAttraction'],
            '/tours/essaouira-day-trip' => ['TouristTrip'],
            '/restaurants/medina-rooftop-dining' => ['Restaurant'],
            '/riads/medina-riads' => ['LodgingBusiness'],
            '/events/marrakech-marathon' => ['Event'],
            '/blog/guides/marrakech-travel-guide' => ['BlogPosting', 'FAQPage'],
        ];

        foreach ($expectations as $url => $expectedTypes) {
            $html = $this->get($url)->assertOk()->getContent();

            $this->assertSame(
                1,
                preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches),
                "No JSON-LD on {$url}"
            );

            $decoded = json_decode($matches[1], true);

            $this->assertIsArray($decoded, "Invalid JSON-LD on {$url}: ".json_last_error_msg());
            $this->assertSame('https://schema.org', $decoded['@context']);

            $types = array_column($decoded['@graph'], '@type');

            foreach ($expectedTypes as $expected) {
                $this->assertContains($expected, $types, "Expected {$expected} in JSON-LD on {$url}");
            }
        }
    }

    public function test_aggregate_rating_is_never_emitted_without_verified_reviews(): void
    {
        // The platform must not invent social proof (§12).
        $html = $this->get('/places/bahia-palace')->assertOk()->getContent();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

        $this->assertStringNotContainsString('aggregateRating', $matches[1]);
    }

    public function test_noindex_pages_are_excluded_from_sitemaps(): void
    {
        $place = Place::query()->published()->first();
        $place->seo()->create(['allow_indexing' => false]);

        $this->get('/sitemaps/places.xml')
            ->assertOk()
            ->assertDontSee($place->url());
    }

    public function test_editor_seo_overrides_win_over_defaults(): void
    {
        $place = Place::query()->published()->first();
        $place->seo()->create([
            'title' => 'A deliberately different title',
            'description' => 'A deliberately different description that is long enough to be real.',
        ]);

        $this->get($place->url())
            ->assertOk()
            ->assertSee('A deliberately different title', false)
            ->assertSee('A deliberately different description', false);
    }

    public function test_search_results_are_noindexed(): void
    {
        // Search pages have no unique content and would otherwise bloat the index.
        $this->get('/search?q=medina')
            ->assertOk()
            ->assertSee('name="robots" content="noindex, follow"', false);
    }

    public function test_sitemap_index_lists_every_section(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk();

        foreach (['pages', 'activities', 'places', 'tours', 'restaurants', 'accommodations', 'events', 'blog'] as $section) {
            $response->assertSee("/sitemaps/{$section}.xml", false);
        }
    }

    public function test_robots_txt_points_at_the_sitemap_and_blocks_admin(): void
    {
        $this->get('/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap: ', false)
            ->assertSee('Disallow: /admin', false)
            ->assertSee('Disallow: /search', false);
    }

    public function test_managed_redirects_return_301(): void
    {
        Redirect::create([
            'from_path' => '/old-marrakech-guide',
            'to_path' => '/travel-guide',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $this->get('/old-marrakech-guide')
            ->assertStatus(301)
            ->assertRedirect('/travel-guide');
    }

    public function test_gone_redirects_return_410(): void
    {
        Redirect::create([
            'from_path' => '/removed-page',
            'to_path' => null,
            'status_code' => 410,
            'is_active' => true,
        ]);

        $this->get('/removed-page')->assertStatus(410);
    }

    public function test_a_live_route_is_never_overridden_by_a_redirect(): void
    {
        Redirect::create([
            'from_path' => '/places',
            'to_path' => '/',
            'status_code' => 301,
            'is_active' => true,
        ]);

        $this->get('/places')->assertOk();
    }
}
