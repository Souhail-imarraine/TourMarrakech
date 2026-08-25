<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Activities\Models\Activity;
use App\Domain\Blog\Models\Post;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Location;
use App\Domain\Dining\Models\Restaurant;
use App\Domain\Events\Models\Event;
use App\Domain\Lodging\Models\Accommodation;
use App\Domain\Places\Models\Place;
use App\Domain\Tours\Models\Tour;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Admin panel access control (master prompt §15, §23). */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_reach_the_dashboard(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    public function test_admin_can_open_every_resource_listing(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();

        $listings = [
            '/admin/activities', '/admin/places', '/admin/tours', '/admin/restaurants',
            '/admin/accommodations', '/admin/events', '/admin/posts',
            '/admin/categories', '/admin/locations', '/admin/redirects',
        ];

        foreach ($listings as $listing) {
            $this->actingAs($admin)->get($listing)->assertOk();
        }
    }

    /**
     * Opening a record for editing is where translatable attributes actually get read,
     * so listing pages alone were never enough: they render fine while every edit form
     * is broken. This walks one real record per resource.
     */
    public function test_admin_can_open_an_edit_form_for_every_content_type(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();

        $records = [
            'activities' => Activity::query()->first(),
            'places' => Place::query()->first(),
            'tours' => Tour::query()->first(),
            'restaurants' => Restaurant::query()->first(),
            'accommodations' => Accommodation::query()->first(),
            'events' => Event::query()->first(),
            'posts' => Post::query()->first(),
            'categories' => Category::query()->first(),
            'locations' => Location::query()->first(),
        ];

        foreach ($records as $resource => $record) {
            $this->assertNotNull($record, "No seeded {$resource} record to edit.");

            $this->actingAs($admin)
                ->get("/admin/{$resource}/{$record->getKey()}/edit")
                ->assertOk();
        }
    }

    public function test_edit_form_receives_translatable_fields_as_plain_values(): void
    {
        // Filament fills forms from attributesToArray(). If that returns the raw locale
        // map, every text input on every edit screen gets an array instead of a string.
        $tour = Tour::query()->with('stops')->first();

        $this->assertIsString($tour->attributesToArray()['title']);
        $this->assertIsString($tour->attributesToArray()['short_description']);
        $this->assertIsString($tour->stops->first()->attributesToArray()['title']);

        // Translatable list fields must stay flat lists, not locale-keyed maps.
        $included = $tour->attributesToArray()['included'];
        $this->assertIsArray($included);
        $this->assertArrayNotHasKey('en', $included);
    }

    public function test_saving_a_translation_preserves_other_locales(): void
    {
        $tour = Tour::query()->first();
        $tour->setTranslation('title', 'fr', 'Excursion dans l\'Atlas')->save();

        $tour->refresh();
        $tour->title = 'An updated English title';
        $tour->save();

        // Editing in English must not wipe the French translation — this is what makes
        // the flattening safe once more locales are enabled.
        $this->assertSame('An updated English title', $tour->fresh()->getTranslation('title', 'en'));
        $this->assertSame('Excursion dans l\'Atlas', $tour->fresh()->getTranslation('title', 'fr'));
    }

    public function test_a_user_with_no_staff_role_cannot_access_the_panel(): void
    {
        $outsider = User::factory()->create();

        // canAccessPanel() gates on role membership, so a plain account is turned away
        // rather than shown an empty dashboard.
        $this->actingAs($outsider)->get('/admin')->assertForbidden();
    }

    public function test_roles_and_permissions_are_seeded(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();
        $editor = User::where('email', 'editor@marrakech.test')->firstOrFail();

        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->can('delete activity'));

        $this->assertTrue($editor->hasRole('editor'));
        $this->assertTrue($editor->can('update post'));
        // Editors run content, not accounts.
        $this->assertFalse($editor->can('delete user'));
    }
}
