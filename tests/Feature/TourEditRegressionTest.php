<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Tours\Models\Tour;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression guard for the tour edit screen.
 *
 * The tour form is the most demanding one in the admin: it combines translatable text,
 * translatable *list* fields (included/excluded) and a relationship repeater whose item
 * labels read translatable values. It broke first when attributesToArray() was returning
 * raw locale maps, so every tour is checked rather than just one.
 */
class TourEditRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_tour_edit_page_renders(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();

        $tours = Tour::query()->get();
        $this->assertGreaterThan(0, $tours->count());

        foreach ($tours as $tour) {
            $this->actingAs($admin)
                ->get("/admin/tours/{$tour->getKey()}/edit")
                ->assertOk();
        }
    }

    public function test_repeater_item_labels_resolve_to_strings(): void
    {
        // itemLabel() is typed ?string; an array here is what produced the TypeError.
        foreach (Tour::query()->with('stops')->get() as $tour) {
            foreach ($tour->stops as $stop) {
                $this->assertIsString($stop->attributesToArray()['title']);
            }
        }
    }
}
