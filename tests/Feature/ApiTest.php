<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Places\Models\Place;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Versioned public API (master prompt §35). */
class ApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_listing_endpoints_return_paginated_resources(): void
    {
        foreach (['activities', 'places', 'tours', 'restaurants', 'accommodations', 'events', 'posts'] as $type) {
            $this->getJson("/api/v1/{$type}")
                ->assertOk()
                ->assertJsonStructure([
                    'data' => [['type', 'id', 'slug', 'title', 'url']],
                    'links',
                    'meta' => ['current_page', 'total'],
                ]);
        }
    }

    public function test_unknown_content_type_returns_404(): void
    {
        $this->getJson('/api/v1/spaceships')->assertNotFound();
    }

    public function test_detail_endpoint_returns_a_single_resource(): void
    {
        $place = Place::query()->published()->first();

        $this->getJson("/api/v1/places/{$place->slug}")
            ->assertOk()
            ->assertJsonPath('data.slug', $place->slug)
            ->assertJsonPath('data.type', 'place');
    }

    public function test_unpublished_content_is_not_exposed(): void
    {
        $place = Place::query()->published()->first();
        $place->update(['status' => 'draft']);

        $this->getJson("/api/v1/places/{$place->slug}")->assertNotFound();
    }

    public function test_ratings_are_null_rather_than_invented(): void
    {
        $response = $this->getJson('/api/v1/places')->assertOk();

        foreach ($response->json('data') as $item) {
            $this->assertNull($item['rating'], 'The API must never report an unverified rating.');
        }
    }

    public function test_search_requires_a_term_and_returns_results(): void
    {
        $this->getJson('/api/v1/search')->assertStatus(422);
        $this->getJson('/api/v1/search?q=medina')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->getJson('/api/v1/activities?per_page=5000')->assertStatus(422);
        $this->getJson('/api/v1/activities?sort=nonsense')->assertStatus(422);
    }

    public function test_category_filter_narrows_results(): void
    {
        $all = $this->getJson('/api/v1/activities?per_page=50')->json('meta.total');
        $filtered = $this->getJson('/api/v1/activities?category=hammam&per_page=50')->json('meta.total');

        $this->assertLessThan($all, $filtered);
    }
}
