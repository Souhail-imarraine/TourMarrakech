<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Blog\Models\Post;
use App\Domain\Bookings\Models\Lead;
use App\Domain\Shared\Models\Setting;
use App\Domain\Shared\Support\Company;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Trust and compliance surface: who runs the site, how to reach them, and on what terms. */
class TrustPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_every_trust_page_is_reachable_and_indexable(): void
    {
        foreach (['/about', '/contact', '/privacy', '/terms'] as $url) {
            $response = $this->get($url)->assertOk();

            // These pages exist to be found — a stray noindex would defeat the point.
            $this->assertStringNotContainsString('noindex', $response->getContent());
        }
    }

    public function test_the_footer_links_to_all_of_them_from_any_page(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee(route('about'))
            ->assertSee(route('contact'))
            ->assertSee(route('privacy'))
            ->assertSee(route('terms'));
    }

    public function test_the_contact_form_stores_a_lead_and_confirms_to_the_visitor(): void
    {
        $this->post('/contact', [
            'name' => 'Sofia Bennani',
            'email' => 'sofia@example.com',
            'subject' => 'correction',
            'message' => 'The opening hours for the Bahia Palace changed last month.',
        ])->assertRedirect()->assertSessionHas('contact_status');

        $lead = Lead::where('email', 'sofia@example.com')->firstOrFail();

        // The subject is prefixed so staff can triage the inbox without opening each one.
        $this->assertStringStartsWith('[correction]', $lead->message);
        $this->assertNull($lead->leadable_type, 'a general message is not about a listing');
    }

    public function test_the_contact_form_rejects_a_bot_and_a_too_short_message(): void
    {
        $this->post('/contact', [
            'name' => 'Bot', 'email' => 'bot@example.com', 'subject' => 'general',
            'message' => 'Buy cheap watches at example.com right now',
            'company' => 'filled by a bot',
        ])->assertSessionHasErrors('company');

        $this->post('/contact', [
            'name' => 'Short', 'email' => 'short@example.com', 'subject' => 'general', 'message' => 'hi',
        ])->assertSessionHasErrors('message');

        $this->assertSame(0, Lead::whereIn('email', ['bot@example.com', 'short@example.com'])->count());
    }

    /**
     * Unfilled business details must stay invisible.
     *
     * A footer showing a blank address or a placeholder phone number is worse for trust
     * than showing nothing, and structured data claiming an address we do not have is a
     * lie told to Google.
     */
    public function test_business_details_are_absent_until_they_are_filled_in(): void
    {
        $this->assertFalse(Company::isContactable());
        $this->assertNull(Company::addressLine());

        $home = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('mailto:', $home);

        $post = $this->get('/')->assertOk();
        $this->assertStringNotContainsString('"telephone"', $post->getContent());
    }

    public function test_filled_business_details_reach_the_footer_and_the_organization_schema(): void
    {
        Setting::put(Company::SETTING_KEY, [
            'email' => 'hello@marrakech-discovery.test',
            'phone' => '+212 5 24 00 00 00',
            'address_street' => '12 Rue de la Kasbah',
            'address_city' => 'Marrakech',
            'address_country_code' => 'MA',
            'instagram' => 'https://instagram.com/example',
        ]);

        $home = $this->get('/')->assertOk();

        $home->assertSee('hello@marrakech-discovery.test')
            ->assertSee('+212 5 24 00 00 00');

        $html = $home->getContent();
        $this->assertStringContainsString('"telephone"', $html);
        $this->assertStringContainsString('PostalAddress', $html);
        $this->assertStringContainsString('instagram.com/example', $html);
        $this->assertStringContainsString('ContactPoint', $html);
    }

    public function test_security_headers_are_present_on_a_public_response(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_the_privacy_notice_states_the_retention_period_actually_configured(): void
    {
        config()->set('marrakech.legal.lead_retention_days', 730);

        // If the configured retention changes, the promise made to visitors changes with it.
        $this->get('/privacy')->assertOk()->assertSee('2 years');
    }

    public function test_an_article_credits_its_author_with_a_bio(): void
    {
        $post = Post::query()->published()->whereNotNull('author_id')->firstOrFail();

        $this->get($post->url())
            ->assertOk()
            ->assertSee('Written by')
            ->assertSee($post->author->name)
            ->assertSee('How we research our guides');
    }
}
