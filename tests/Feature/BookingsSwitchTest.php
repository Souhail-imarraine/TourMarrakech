<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Activities\Models\Activity;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Shared\Models\Setting;
use App\Models\User;
use Database\Seeders\ActivitySeeder;
use Database\Seeders\CategorySeeder;
use Database\Seeders\LocationSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookingsSwitchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_bookings_are_off_by_default(): void
    {
        $this->assertFalse(Setting::bookingsEnabled());
    }

    /** Bookings are staff-created from an enquiry, so there is no factory to lean on. */
    private function makeBooking(): Booking
    {
        return Booking::create([
            'customer_name' => 'Sofia Bennani',
            'customer_email' => 'sofia@example.com',
            'people' => 2,
            'status' => 'pending',
            'currency' => 'EUR',
            'payment_status' => 'unpaid',
            'amount_minor' => 24000,
        ]);
    }

    public function test_booking_pages_are_hidden_while_the_switch_is_off(): void
    {
        $booking = $this->makeBooking();

        $this->get("/booking/{$booking->reference}")->assertNotFound();
        $this->post("/booking/{$booking->reference}/pay")->assertNotFound();
        $this->post('/webhooks/stripe')->assertNotFound();
    }

    public function test_booking_pages_open_once_the_switch_is_on(): void
    {
        Setting::put(Setting::BOOKINGS_ENABLED, true);
        $booking = $this->makeBooking();

        // No longer a 404: the route exists again. What it answers with is the payment
        // flow's business, not this switch's.
        $this->get("/booking/{$booking->reference}")->assertOk();
    }

    public function test_the_switch_survives_a_round_trip_through_the_cache(): void
    {
        Setting::put(Setting::BOOKINGS_ENABLED, true);
        $this->assertTrue(Setting::bookingsEnabled());

        // Writing false must not read as "absent, fall back to the default".
        Setting::put(Setting::BOOKINGS_ENABLED, false);
        $this->assertFalse(Setting::bookingsEnabled());
    }

    /**
     * The point of switching bookings off is that demand still gets captured — as an
     * enquiry rather than a reservation. If this breaks, the switch costs real leads.
     */
    public function test_enquiries_still_work_while_bookings_are_off(): void
    {
        $this->seed(LocationSeeder::class);
        $this->seed(CategorySeeder::class);
        $this->seed(ActivitySeeder::class);

        $activity = Activity::query()->firstOrFail();

        $this->post("/enquire/activity/{$activity->slug}", [
            'name' => 'Sofia Bennani',
            'email' => 'sofia@example.com',
            'message' => 'Is this available in October for four people?',
        ])->assertRedirect();

        $this->assertDatabaseHas('leads', ['email' => 'sofia@example.com']);
    }

    public function test_only_an_admin_reaches_the_settings_screen(): void
    {
        $this->actingAs(User::where('email', 'admin@marrakech.test')->firstOrFail())
            ->get('/admin/site-settings')
            ->assertOk();

        // Filament bounces a user who fails canAccess() rather than rendering a 403.
        $this->actingAs(User::where('email', 'editor@marrakech.test')->firstOrFail())
            ->get('/admin/site-settings')
            ->assertRedirect();
    }
}
