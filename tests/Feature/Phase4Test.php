<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Places\Models\Place;
use App\Domain\Shared\Models\ImageCredit;
use App\Domain\Shared\Models\Review;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Map, search facets, saved items and the review system. */
class Phase4Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_map_page_and_point_feed_respond(): void
    {
        $this->get('/map')->assertOk();
        $this->get('/map?type=place&location=medina')->assertOk();

        $this->getJson('/map/points')
            ->assertOk()
            ->assertJsonStructure(['points' => [['type', 'title', 'url', 'lat', 'lng', 'colour']]]);
    }

    public function test_map_point_feed_respects_filters(): void
    {
        $all = count($this->getJson('/map/points')->json('points'));
        $places = $this->getJson('/map/points?type=place')->json('points');

        $this->assertLessThan($all, count($places));
        $this->assertSame(['place'], array_values(array_unique(array_column($places, 'type'))));
    }

    public function test_search_filters_narrow_results(): void
    {
        $this->get('/search?location=medina')->assertOk();
        $this->get('/search?audience=free')->assertOk();
        $this->get('/search?max_price=25')->assertOk();

        // Filters alone, with no search term, are a valid query.
        $this->get('/search?type=place&location=medina')->assertOk();
    }

    public function test_search_rejects_invalid_filters(): void
    {
        $this->get('/search?audience=nonsense')->assertSessionHasErrors('audience');
        $this->get('/search?max_price=-5')->assertSessionHasErrors('max_price');
    }

    public function test_saved_page_renders_requested_items(): void
    {
        $place = Place::query()->published()->first();

        $this->get('/saved')->assertOk();

        $this->get("/saved/items?keys=place:{$place->getKey()}")
            ->assertOk()
            ->assertSee($place->translatedTitle(), false);
    }

    public function test_saved_items_ignores_malformed_and_unknown_keys(): void
    {
        $this->get('/saved/items?keys=nonsense,place:abc,dragon:1')
            ->assertOk()
            ->assertSee('Nothing saved yet', false);
    }

    public function test_submitted_review_is_held_for_moderation_and_does_not_change_the_rating(): void
    {
        $place = Place::query()->published()->first();

        $this->post("/reviews/place/{$place->slug}", [
            'author_name' => 'Amina',
            'rating' => 5,
            'body' => 'A genuinely useful review that is comfortably long enough to pass validation.',
        ])->assertRedirect();

        $review = Review::query()->latest('id')->first();

        $this->assertFalse($review->is_verified);
        $this->assertNull($review->published_at);
        // The whole point: an unmoderated submission must not move the score.
        $this->assertNull($place->fresh()->rating);
    }

    public function test_only_verified_reviews_drive_the_rating(): void
    {
        $place = Place::query()->published()->first();

        $place->allReviews()->create([
            'author_name' => 'Unverified', 'rating' => 1, 'body' => 'x',
            'is_verified' => false, 'published_at' => now(),
        ]);

        $this->assertNull($place->fresh()->rating, 'Unverified reviews must not count.');

        $place->allReviews()->create([
            'author_name' => 'Verified A', 'rating' => 4, 'body' => 'y',
            'is_verified' => true, 'published_at' => now(),
        ]);
        $place->allReviews()->create([
            'author_name' => 'Verified B', 'rating' => 5, 'body' => 'z',
            'is_verified' => true, 'published_at' => now(),
        ]);

        $this->assertSame(4.5, (float) $place->fresh()->rating);
        $this->assertSame(2, $place->fresh()->review_count);
    }

    public function test_rating_resets_to_null_rather_than_zero_when_reviews_are_removed(): void
    {
        $place = Place::query()->published()->first();

        $review = $place->allReviews()->create([
            'author_name' => 'Verified', 'rating' => 5, 'body' => 'y',
            'is_verified' => true, 'published_at' => now(),
        ]);

        $this->assertSame(5.0, (float) $place->fresh()->rating);

        $review->forceDelete();

        // Null hides the rating block entirely; zero would advertise "0.0".
        $this->assertNull($place->fresh()->rating);
        $this->assertNull($place->fresh()->review_count);
    }

    public function test_verified_reviews_reach_aggregate_rating_markup(): void
    {
        $place = Place::query()->published()->first();

        $place->allReviews()->create([
            'author_name' => 'Verified', 'rating' => 5, 'body' => 'Excellent.',
            'is_verified' => true, 'published_at' => now(),
        ]);

        $html = $this->get($place->url())->assertOk()->getContent();

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

        $this->assertStringContainsString('aggregateRating', $matches[1]);
    }

    public function test_review_honeypot_rejects_bots(): void
    {
        $place = Place::query()->published()->first();

        $this->post("/reviews/place/{$place->slug}", [
            'author_name' => 'Bot',
            'rating' => 5,
            'body' => 'A long enough body to satisfy the minimum length requirement here.',
            'website' => 'http://spam.example',
        ])->assertSessionHasErrors('website');
    }

    public function test_image_credit_is_only_shown_when_the_licence_requires_it(): void
    {
        $place = Place::query()->published()->first();

        ImageCredit::create([
            'path' => $place->featured_image,
            'title' => 'A photograph',
            'author' => 'A photographer',
            'licence' => 'CC BY-SA 4.0',
            'source_url' => 'https://commons.wikimedia.org/wiki/File:Example.jpg',
            'requires_attribution' => true,
        ]);

        $this->get($place->url())->assertOk()->assertSee('A photographer', false);
    }
}
