<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\Lead;
use App\Domain\Partners\Models\Partner;
use App\Domain\Places\Models\Place;
use App\Domain\Shared\Models\Favorite;
use App\Domain\Shared\Models\Setting;
use App\Models\User;
use App\Services\PaymentService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Visitor accounts, favourites sync, the partner portal and booking payments. */
class AccountsAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_a_visitor_can_register_and_guest_favourites_are_merged(): void
    {
        $place = Place::query()->published()->first();

        $this->post('/register', [
            'name' => 'Traveller',
            'email' => 'traveller@example.com',
            'password' => 'Marrakech2026pass',
            'password_confirmation' => 'Marrakech2026pass',
            'guest_favourites' => "place:{$place->getKey()}",
        ])->assertRedirect(route('saved'));

        $user = User::where('email', 'traveller@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        // Signing up must not discard what was saved as a guest.
        $this->assertSame(["place:{$place->getKey()}"], Favorite::keysFor($user));
    }

    public function test_login_merges_rather_than_replaces_the_account_list(): void
    {
        $place = Place::query()->published()->first();
        $other = Place::query()->published()->skip(1)->first();

        $user = User::create([
            'name' => 'Returning', 'email' => 'returning@example.com',
            'password' => Hash::make('Marrakech2026pass'),
        ]);

        Favorite::addKeys($user, ["place:{$other->getKey()}"]);

        $this->post('/login', [
            'email' => 'returning@example.com',
            'password' => 'Marrakech2026pass',
            'guest_favourites' => "place:{$place->getKey()}",
        ])->assertRedirect();

        // Both the old account list and the guest list survive.
        $keys = Favorite::keysFor($user);
        $this->assertContains("place:{$place->getKey()}", $keys);
        $this->assertContains("place:{$other->getKey()}", $keys);
    }

    public function test_login_failure_does_not_reveal_whether_the_account_exists(): void
    {
        User::create([
            'name' => 'X', 'email' => 'known@example.com', 'password' => Hash::make('Marrakech2026pass'),
        ]);

        $known = $this->post('/login', ['email' => 'known@example.com', 'password' => 'wrong-password']);
        $unknown = $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password']);

        $this->assertSame(
            $known->getSession()->get('errors')->first('email'),
            $unknown->getSession()->get('errors')->first('email'),
        );
        $this->assertGuest();
    }

    public function test_favourite_toggle_requires_authentication_and_a_real_item(): void
    {
        $place = Place::query()->published()->first();

        $this->postJson('/favourites/toggle', ['key' => "place:{$place->getKey()}"])->assertUnauthorized();

        $user = User::create([
            'name' => 'A', 'email' => 'a@example.com', 'password' => Hash::make('Marrakech2026pass'),
        ]);

        $this->actingAs($user)
            ->postJson('/favourites/toggle', ['key' => "place:{$place->getKey()}"])
            ->assertOk()->assertJson(['saved' => true]);

        // Toggling again removes it.
        $this->actingAs($user)
            ->postJson('/favourites/toggle', ['key' => "place:{$place->getKey()}"])
            ->assertOk()->assertJson(['saved' => false]);

        $this->actingAs($user)
            ->postJson('/favourites/toggle', ['key' => 'dragon:1'])
            ->assertStatus(422);
    }

    public function test_favourites_never_resurrect_unpublished_content(): void
    {
        $place = Place::query()->published()->first();
        $place->update(['status' => 'draft']);

        $user = User::create([
            'name' => 'B', 'email' => 'b@example.com', 'password' => Hash::make('Marrakech2026pass'),
        ]);

        // A stale localStorage key must not save a draft into an account.
        $this->assertSame(0, Favorite::addKeys($user, ["place:{$place->getKey()}"]));
    }

    public function test_a_visitor_account_cannot_reach_either_panel(): void
    {
        $user = User::create([
            'name' => 'C', 'email' => 'c@example.com', 'password' => Hash::make('Marrakech2026pass'),
        ]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
        $this->actingAs($user)->get('/partner')->assertForbidden();
    }

    public function test_partner_portal_requires_the_partner_role_and_a_linked_partner(): void
    {
        $user = User::create([
            'name' => 'P', 'email' => 'p@example.com', 'password' => Hash::make('Marrakech2026pass'),
        ]);
        $user->assignRole('partner');

        // Role alone is not enough — there must be a business behind it.
        $this->actingAs($user)->get('/partner')->assertForbidden();

        $partner = Partner::create(['name' => 'Riad Portal', 'status' => 'active']);
        $partner->users()->attach($user, ['role' => 'owner']);

        $this->actingAs($user->fresh())->get('/partner')->assertOk();
    }

    public function test_a_partner_only_sees_enquiries_for_its_own_listings(): void
    {
        $mine = Place::query()->published()->first();
        $theirs = Place::query()->published()->skip(1)->first();

        $user = User::create([
            'name' => 'Owner', 'email' => 'owner@example.com', 'password' => Hash::make('Marrakech2026pass'),
        ]);
        $user->assignRole('partner');

        $partner = Partner::create(['name' => 'Riad Scoped', 'status' => 'active']);
        $partner->users()->attach($user, ['role' => 'owner']);
        $partner->listings()->create([
            'listable_type' => $mine->getMorphClass(), 'listable_id' => $mine->getKey(),
        ]);

        Lead::create([
            'name' => 'Mine', 'email' => 'm@example.com',
            'leadable_type' => $mine->getMorphClass(), 'leadable_id' => $mine->getKey(),
        ]);
        Lead::create([
            'name' => 'Theirs', 'email' => 't@example.com',
            'leadable_type' => $theirs->getMorphClass(), 'leadable_id' => $theirs->getKey(),
        ]);

        $this->actingAs($user->fresh())
            ->get('/partner/partner-leads')
            ->assertOk()
            ->assertSee('Mine')
            // The scoping is the whole security model of the portal.
            ->assertDontSee('Theirs');
    }

    /**
     * These three cover the booking flow itself, which is gated behind the bookings switch
     * in Admin → Settings and ships off. They turn it on deliberately; BookingsSwitchTest
     * covers what happens when it is off.
     */
    public function test_booking_page_is_reachable_by_reference_and_is_noindexed(): void
    {
        Setting::put(Setting::BOOKINGS_ENABLED, true);

        $booking = Booking::create([
            'customer_name' => 'Traveller', 'people' => 2, 'amount_minor' => 15000,
        ]);

        $this->get("/booking/{$booking->reference}")
            ->assertOk()
            ->assertSee($booking->reference)
            ->assertSee('noindex, follow', false);

        $this->get('/booking/MRK-NOTREAL')->assertNotFound();
    }

    public function test_payments_are_disabled_until_stripe_is_configured(): void
    {
        Setting::put(Setting::BOOKINGS_ENABLED, true);
        config()->set('services.stripe.secret', null);

        $booking = Booking::create([
            'customer_name' => 'Traveller', 'people' => 1, 'amount_minor' => 9900,
        ]);

        $this->assertFalse(app(PaymentService::class)->isEnabled());

        // No payment button, and the endpoint refuses rather than erroring at Stripe.
        $this->get("/booking/{$booking->reference}")->assertOk()->assertDontSee('Pay 99.00');
        $this->post("/booking/{$booking->reference}/pay")->assertStatus(503);
    }

    public function test_webhook_rejects_an_unsigned_payload(): void
    {
        Setting::put(Setting::BOOKINGS_ENABLED, true);
        config()->set('services.stripe.webhook_secret', 'whsec_test');

        // Without a valid signature anyone could mark bookings paid by POSTing JSON.
        $this->postJson('/webhooks/stripe', ['type' => 'checkout.session.completed'])
            ->assertStatus(400)
            ->assertJson(['received' => false]);
    }
}
