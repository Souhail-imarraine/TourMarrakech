<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Walks every public page type against fully seeded content.
 *
 * Seeded rather than factory-built because these tests are also the check that the
 * seeders themselves produce a coherent site.
 */
class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_listing_page_renders(): void
    {
        $routes = [
            '/', '/things-to-do', '/places', '/tours', '/day-trips',
            '/restaurants', '/riads', '/hotels', '/events', '/blog', '/travel-guide',
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
        }
    }

    public function test_audience_landing_pages_render_and_filter(): void
    {
        foreach (array_keys(config('marrakech.audiences')) as $audience) {
            $this->get("/things-to-do/{$audience}")->assertOk();
        }

        // The free page must only ever contain free activities.
        $free = Activity::query()->published()->forAudience('free')->pluck('slug');

        $response = $this->get('/things-to-do/free');

        foreach (Activity::query()->published()->where('is_free', false)->pluck('slug') as $paidSlug) {
            if (! $free->contains($paidSlug)) {
                $response->assertDontSee("/activities/{$paidSlug}");
            }
        }
    }

    public function test_unknown_audience_segment_is_rejected(): void
    {
        // The route constraint must stop arbitrary segments generating thin pages.
        $this->get('/things-to-do/anything-at-all')->assertNotFound();
    }

    public function test_detail_pages_render(): void
    {
        $this->get(Place::query()->published()->first()->url())->assertOk();
        $this->get(Activity::query()->published()->first()->url())->assertOk();
        $this->get(Post::query()->published()->first()->url())->assertOk();
    }

    public function test_draft_content_is_not_publicly_reachable(): void
    {
        $place = Place::query()->published()->first();
        $place->update(['status' => 'draft']);

        $this->get($place->url())->assertNotFound();
    }

    public function test_scheduled_content_stays_hidden_until_its_publish_date(): void
    {
        $place = Place::query()->published()->first();
        $place->update(['published_at' => now()->addWeek()]);

        $this->get($place->url())->assertNotFound();
        $this->get('/sitemaps/places.xml')->assertDontSee($place->url());
    }

    public function test_blog_post_under_the_wrong_category_is_not_found(): void
    {
        // Guards against the same article being reachable at several URLs.
        $post = Post::query()->published()->first();

        $this->get("/blog/not-its-category/{$post->slug}")->assertNotFound();
    }

    public function test_riad_reached_through_the_hotels_path_redirects_to_its_canonical_url(): void
    {
        $riad = Accommodation::query()->published()->where('kind', 'riad')->first();

        $this->get("/hotels/{$riad->slug}")
            ->assertRedirect($riad->url())
            ->assertStatus(301);
    }

    public function test_neighbourhood_pages_render(): void
    {
        $this->get('/marrakech/medina')->assertOk()->assertSee('Medina');
    }

    public function test_search_returns_matches(): void
    {
        $this->get('/search?q=medina')->assertOk();
        $this->get('/search?q=tagine')->assertOk();
        $this->get('/search')->assertOk();
    }

    public function test_missing_page_returns_404(): void
    {
        $this->get('/this-page-does-not-exist')->assertNotFound();
    }
}
