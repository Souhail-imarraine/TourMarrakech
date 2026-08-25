<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Order matters: locations and categories are referenced by everything that follows,
 * and tours resolve their itinerary stops against places that must already exist.
 *
 * Every seeder uses updateOrCreate keyed on slug, so re-running is safe and does not
 * duplicate content.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            LocationSeeder::class,
            CategorySeeder::class,
            PlaceSeeder::class,
            ActivitySeeder::class,
            TourSeeder::class,
            DiningAndLodgingSeeder::class,
            BlogSeeder::class,
            // Last: itineraries reference places, activities, tours and restaurants by slug.
            ItinerarySeeder::class,
        ]);
    }
}
