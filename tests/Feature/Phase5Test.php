<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\Lead;
use App\Domain\Partners\Models\Partner;
use App\Domain\Places\Models\Place;
use App\Domain\Shared\Models\AuditLog;
use App\Domain\Shared\Models\NewsletterSubscriber;
use App\Domain\Shared\Models\Setting;
use App\Models\User;
use App\Notifications\ConfirmNewsletterSubscription;
use App\Notifications\LeadReceived;
use App\Services\WhatsAppLinkBuilder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Enquiries, bookings, WhatsApp, partners, audit logs and newsletter mail. */
class Phase5Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_enquiry_is_stored_and_staff_are_notified(): void
    {
        Notification::fake();

        $place = Place::query()->published()->first();

        $this->post("/enquire/place/{$place->slug}", [
            'name' => 'Amina',
            'email' => 'amina@example.com',
            'message' => 'Is this suitable for young children?',
            'people' => 3,
        ])->assertRedirect();

        $lead = Lead::query()->latest('id')->first();

        $this->assertSame('Amina', $lead->name);
        $this->assertSame('new', $lead->status);
        $this->assertTrue($lead->leadable->is($place));

        Notification::assertSentTo(
            User::where('email', 'admin@marrakech.test')->first(),
            LeadReceived::class
        );
    }

    public function test_enquiry_requires_a_way_to_reply(): void
    {
        $place = Place::query()->published()->first();

        // Neither email nor phone: there would be no way to answer.
        $this->post("/enquire/place/{$place->slug}", ['name' => 'Nobody'])
            ->assertSessionHasErrors('email');
    }

    public function test_enquiry_honeypot_rejects_bots(): void
    {
        $place = Place::query()->published()->first();

        $this->post("/enquire/place/{$place->slug}", [
            'name' => 'Bot', 'email' => 'bot@example.com', 'company' => 'spam',
        ])->assertSessionHasErrors('company');
    }

    public function test_enquiry_rejects_a_date_in_the_past(): void
    {
        $place = Place::query()->published()->first();

        $this->post("/enquire/place/{$place->slug}", [
            'name' => 'Amina', 'email' => 'a@example.com',
            'preferred_date' => now()->subWeek()->toDateString(),
        ])->assertSessionHasErrors('preferred_date');
    }

    public function test_whatsapp_button_is_hidden_until_a_number_is_configured(): void
    {
        config()->set('marrakech.whatsapp.number', null);
        $builder = new WhatsAppLinkBuilder;

        $this->assertFalse($builder->isEnabled());
        $this->assertNull($builder->for());

        // A dead WhatsApp button is worse than none, so nothing renders.
        $place = Place::query()->published()->first();
        $this->get($place->url())->assertOk()->assertDontSee('wa.me', false);
    }

    public function test_whatsapp_link_carries_the_subject_and_details(): void
    {
        config()->set('marrakech.whatsapp.number', '+212 600-000000');

        $place = Place::query()->published()->first();
        $link = (new WhatsAppLinkBuilder)->for($place, ['people' => 2, 'date' => '2026-05-01']);

        // Number is normalised to digits only for wa.me.
        $this->assertStringStartsWith('https://wa.me/212600000000?text=', $link);

        $decoded = urldecode($link);
        $this->assertStringContainsString($place->translatedTitle(), $decoded);
        $this->assertStringContainsString('People: 2', $decoded);
    }

    public function test_booking_reference_is_generated_and_unique(): void
    {
        $a = Booking::create(['customer_name' => 'A', 'people' => 2]);
        $b = Booking::create(['customer_name' => 'B', 'people' => 2]);

        $this->assertNotSame($a->reference, $b->reference);
        $this->assertStringStartsWith('MRK-', $a->reference);
        // Ambiguous characters are removed so references can be read aloud.
        $this->assertDoesNotMatchRegularExpression('/[OI01]/', substr($a->reference, 4));
    }

    public function test_booking_commission_is_calculated_from_minor_units(): void
    {
        $booking = Booking::create([
            'customer_name' => 'A', 'amount_minor' => 20000, 'commission_percent' => 15,
        ]);

        $this->assertSame(200.0, $booking->amount());
        $this->assertSame(30.0, $booking->commission());
    }

    public function test_audit_log_records_content_changes_with_the_user(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();
        $place = Place::query()->published()->first();

        $this->actingAs($admin);
        $place->update(['status' => 'draft']);

        $log = AuditLog::query()->where('auditable_type', 'place')->latest('id')->first();

        $this->assertSame('updated', $log->event);
        $this->assertSame($admin->name, $log->user_name);
        $this->assertArrayHasKey('status', $log->changes);
    }

    public function test_audit_log_ignores_derived_columns(): void
    {
        $place = Place::query()->published()->first();
        $before = AuditLog::query()->count();

        // search_text is rewritten on every save; logging it would bury real edits.
        $place->touch();
        $place->save();

        $this->assertSame($before, AuditLog::query()->count());
    }

    public function test_newsletter_signup_sends_a_confirmation_and_stays_pending(): void
    {
        Notification::fake();

        $this->post('/newsletter', ['email' => 'reader@example.com'])->assertRedirect();

        $subscriber = NewsletterSubscriber::where('email', 'reader@example.com')->firstOrFail();

        $this->assertSame('pending', $subscriber->status);
        $this->assertNotNull($subscriber->consented_at);
        Notification::assertSentOnDemand(ConfirmNewsletterSubscription::class);

        // Pending addresses must never be mailable.
        $this->assertSame(0, NewsletterSubscriber::query()->mailable()->count());
    }

    public function test_newsletter_confirmation_link_activates_the_subscription(): void
    {
        $this->post('/newsletter', ['email' => 'reader@example.com']);
        $subscriber = NewsletterSubscriber::where('email', 'reader@example.com')->firstOrFail();

        $this->get(route('newsletter.confirm', $subscriber->confirmation_token))->assertRedirect();

        $this->assertSame('confirmed', $subscriber->fresh()->status);
        $this->assertSame(1, NewsletterSubscriber::query()->mailable()->count());
    }

    public function test_partner_links_to_its_listings_and_leads(): void
    {
        $place = Place::query()->published()->first();

        $partner = Partner::create(['name' => 'Riad Test', 'status' => 'active']);
        $partner->listings()->create([
            'listable_type' => $place->getMorphClass(),
            'listable_id' => $place->getKey(),
        ]);

        Lead::create([
            'name' => 'Enquirer', 'email' => 'e@example.com',
            'leadable_type' => $place->getMorphClass(), 'leadable_id' => $place->getKey(),
        ]);

        $this->assertSame('riad-test', $partner->slug);
        $this->assertCount(1, $partner->leads());
        // Verification is a human act, never implied by signing up.
        $this->assertFalse($partner->isVerified());
    }

    public function test_admin_can_open_the_new_resources(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();

        foreach (['/admin/leads', '/admin/partners'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    /** Bookings ship switched off, and the admin screen follows the switch. */
    public function test_the_bookings_screen_tracks_the_bookings_switch(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();

        $this->actingAs($admin)->get('/admin/bookings')->assertForbidden();

        Setting::put(Setting::BOOKINGS_ENABLED, true);

        $this->actingAs($admin)->get('/admin/bookings')->assertOk();
    }

    public function test_analytics_scripts_are_absent_outside_production(): void
    {
        config()->set('marrakech.analytics.ga4_id', 'G-TEST123');

        // Local and test traffic must never reach GA.
        $this->get('/')->assertOk()->assertDontSee('googletagmanager', false);
    }
}
