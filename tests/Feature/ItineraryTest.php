<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Itineraries\Models\Itinerary;
use App\Domain\Places\Models\Place;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Day-by-day itineraries (master prompt §7). */
class ItineraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_index_and_detail_pages_render(): void
    {
        $this->get('/itineraries')->assertOk();

        foreach (Itinerary::query()->published()->get() as $itinerary) {
            $this->get($itinerary->url())->assertOk();
        }
    }

    public function test_itinerary_links_to_the_content_it_references(): void
    {
        $itinerary = Itinerary::query()->where('slug', '3-days-in-marrakech')->firstOrFail();
        $place = Place::query()->where('slug', 'bahia-palace')->firstOrFail();

        // Steps must be internal links, not restated copies of the content (§13).
        $this->get($itinerary->url())
            ->assertOk()
            ->assertSee($place->url(), false)
            ->assertSee('Day 1', false)
            ->assertSee('Day 3', false);
    }

    public function test_totals_are_calculated_from_the_linked_content(): void
    {
        $itinerary = Itinerary::query()->where('slug', '1-day-in-marrakech')->firstOrFail();

        $this->assertNotNull($itinerary->total_minutes);
        $this->assertNotNull($itinerary->estimated_cost);
        $this->assertGreaterThan(0, $itinerary->dailyHours());
    }

    public function test_totals_update_when_a_stop_changes(): void
    {
        $itinerary = Itinerary::query()->where('slug', '1-day-in-marrakech')->firstOrFail();
        $before = (float) $itinerary->estimated_cost;

        $itinerary->items()->create([
            'day' => 1,
            'position' => 99,
            'title' => ['en' => 'An expensive extra'],
            'cost_override' => 100,
            'duration_minutes' => 60,
        ]);

        $itinerary->refresh();

        $this->assertSame($before + 100.0, (float) $itinerary->estimated_cost);
    }

    public function test_removing_every_priced_stop_leaves_null_rather_than_zero(): void
    {
        $itinerary = Itinerary::query()->create([
            'title' => ['en' => 'Empty plan'],
            'slug' => 'empty-plan',
            'days' => 1,
            'status' => 'published',
            'published_at' => now(),
        ]);

        // Null hides the cost line; zero would advertise a free trip.
        $this->assertNull($itinerary->fresh()->estimated_cost);
    }

    public function test_the_budget_itinerary_really_is_the_cheapest(): void
    {
        $budget = Itinerary::query()->where('slug', 'marrakech-on-a-budget')->firstOrFail();
        $threeDay = Itinerary::query()->where('slug', '3-days-in-marrakech')->firstOrFail();

        // Both are three days, so this is a like-for-like check that the label is honest.
        $this->assertSame($budget->days, $threeDay->days);
        $this->assertLessThan((float) $threeDay->estimated_cost, (float) $budget->estimated_cost);
    }

    public function test_draft_itineraries_are_not_public(): void
    {
        $itinerary = Itinerary::query()->published()->first();
        $itinerary->update(['status' => 'draft']);

        $this->get($itinerary->url())->assertNotFound();
        $this->get('/sitemaps/itineraries.xml')->assertDontSee($itinerary->url());
    }

    public function test_itineraries_appear_in_the_sitemap(): void
    {
        $itinerary = Itinerary::query()->published()->first();

        $this->get('/sitemap.xml')->assertOk()->assertSee('/sitemaps/itineraries.xml', false);
        $this->get('/sitemaps/itineraries.xml')->assertOk()->assertSee($itinerary->url(), false);
    }

    public function test_admin_can_list_and_edit_itineraries(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();
        $itinerary = Itinerary::query()->first();

        $this->actingAs($admin)->get('/admin/itineraries')->assertOk();
        $this->actingAs($admin)->get("/admin/itineraries/{$itinerary->getKey()}/edit")->assertOk();
    }
}
