<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Blog\Models\Post;
use App\Domain\Seo\Models\KeywordTarget;
use App\Filament\Widgets\KeywordCoverage;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Keyword research tracking (master prompt §10, §25). */
class KeywordTargetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_it_parses_a_semrush_paste_including_headers_and_abbreviations(): void
    {
        $raw = "Keywords\tVolume\tKD %\n"
            ."things to do in marrakech\t2.9K\t16\n"
            ."things to do in marrakech morocco\t2.4K\t22%\n"
            ."best things to do in marrakech\t260\t7\n"
            ."\n"
            ."global term\t22.4K\t35";

        $rows = KeywordTarget::parseExport($raw);

        // The header row and the blank line must not become keywords.
        $this->assertCount(4, $rows);
        $this->assertSame('things to do in marrakech', $rows[0]['keyword']);
        $this->assertSame(2900, $rows[0]['search_volume']);
        $this->assertSame(16, $rows[0]['difficulty']);
        // "2.4K" and a trailing % both parse.
        $this->assertSame(2400, $rows[1]['search_volume']);
        $this->assertSame(22, $rows[1]['difficulty']);
        $this->assertSame(22400, $rows[3]['search_volume']);
    }

    public function test_it_parses_comma_and_space_separated_rows(): void
    {
        $rows = KeywordTarget::parseExport("marrakech riads, 480, 12\nmarrakech souks    320    9");

        $this->assertSame('marrakech riads', $rows[0]['keyword']);
        $this->assertSame(480, $rows[0]['search_volume']);
        $this->assertSame('marrakech souks', $rows[1]['keyword']);
        $this->assertSame(9, $rows[1]['difficulty']);
    }

    public function test_keywords_are_deduplicated_per_country(): void
    {
        KeywordTarget::create(['keyword' => 'marrakech tours', 'country' => 'us', 'search_volume' => 100]);
        KeywordTarget::create(['keyword' => 'marrakech tours', 'country' => 'uk', 'search_volume' => 400]);

        // Same phrase, different market — two rows, because volume differs by market.
        $this->assertSame(2, KeywordTarget::where('keyword', 'marrakech tours')->count());
    }

    public function test_a_keyword_mapped_to_a_route_is_not_counted_as_a_gap(): void
    {
        KeywordTarget::create(['keyword' => 'things to do in marrakech', 'route_name' => 'activities.index']);
        KeywordTarget::create(['keyword' => 'marrakech in january']);

        $this->assertSame(1, KeywordTarget::query()->unmapped()->count());
        $this->assertSame('marrakech in january', KeywordTarget::query()->unmapped()->first()->keyword);
    }

    public function test_marking_a_keyword_primary_writes_it_into_the_page_seo_record(): void
    {
        $post = Post::query()->published()->first();

        KeywordTarget::create([
            'keyword' => 'marrakech travel guide',
            'targetable_type' => $post->getMorphClass(),
            'targetable_id' => $post->getKey(),
            'is_primary' => true,
        ]);

        // This is what activates the "focus keyword in title" check in SeoScorer.
        $this->assertSame('marrakech travel guide', $post->fresh()->seo->focus_keyword);
    }

    public function test_only_one_keyword_can_be_primary_for_a_page(): void
    {
        $post = Post::query()->published()->first();

        $first = KeywordTarget::create([
            'keyword' => 'first term',
            'targetable_type' => $post->getMorphClass(),
            'targetable_id' => $post->getKey(),
            'is_primary' => true,
        ]);

        KeywordTarget::create([
            'keyword' => 'second term',
            'targetable_type' => $post->getMorphClass(),
            'targetable_id' => $post->getKey(),
            'is_primary' => true,
        ]);

        // Promoting the second demotes the first, so a page always has exactly one target.
        $this->assertFalse($first->fresh()->is_primary);
        $this->assertSame('second term', $post->fresh()->seo->focus_keyword);
    }

    public function test_a_hand_written_focus_keyword_is_not_overwritten(): void
    {
        $post = Post::query()->published()->first();
        $post->seo()->create(['focus_keyword' => 'chosen by an editor']);

        KeywordTarget::create([
            'keyword' => 'automated suggestion',
            'targetable_type' => $post->getMorphClass(),
            'targetable_id' => $post->getKey(),
            'is_primary' => true,
        ]);

        // A deliberate override in the SEO panel wins over the automation.
        $this->assertSame('chosen by an editor', $post->fresh()->seo->focus_keyword);
    }

    public function test_opportunity_ordering_prefers_winnable_volume(): void
    {
        KeywordTarget::create(['keyword' => 'big but hard', 'search_volume' => 5000, 'difficulty' => 80]);
        KeywordTarget::create(['keyword' => 'smaller but easy', 'search_volume' => 2900, 'difficulty' => 16]);

        // 2900/16 beats 5000/80 — reachable traffic, not raw volume.
        $this->assertSame('smaller but easy', KeywordTarget::query()->byOpportunity()->first()->keyword);
    }

    public function test_difficulty_labels_match_the_research_tool_bands(): void
    {
        $this->assertSame('very easy', (new KeywordTarget(['difficulty' => 7]))->difficultyLabel());
        $this->assertSame('easy', (new KeywordTarget(['difficulty' => 16]))->difficultyLabel());
        $this->assertSame('very hard', (new KeywordTarget(['difficulty' => 85]))->difficultyLabel());
        $this->assertSame('unknown', (new KeywordTarget)->difficultyLabel());
    }

    /**
     * Renders the list with rows of every mapping shape.
     *
     * The earlier version of this test created no keywords, so the table rendered empty
     * and never touched the targetable relation — which is exactly the code path that was
     * broken in the browser. An admin-screen test with no rows proves almost nothing.
     */
    public function test_admin_keyword_screen_renders_every_mapping_shape(): void
    {
        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();
        $post = Post::query()->published()->first();

        // Mapped to a record — reads the polymorphic relation for the Page column.
        KeywordTarget::create([
            'keyword' => 'marrakech travel guide',
            'search_volume' => 1200,
            'difficulty' => 24,
            'targetable_type' => $post->getMorphClass(),
            'targetable_id' => $post->getKey(),
        ]);

        // Mapped to a listing route.
        KeywordTarget::create([
            'keyword' => 'things to do in marrakech',
            'search_volume' => 2900,
            'difficulty' => 16,
            'route_name' => 'activities.index',
        ]);

        // Unmapped — a content gap.
        KeywordTarget::create(['keyword' => 'marrakech in january', 'search_volume' => 400]);

        $this->actingAs($admin)
            ->get('/admin/keyword-targets')
            ->assertOk()
            ->assertSee('marrakech travel guide')
            ->assertSee('things to do in marrakech');

        $this->actingAs($admin)->get('/admin')->assertOk();
    }

    /**
     * Renders the dashboard with keywords present.
     *
     * The widget short-circuits when nothing is tracked, so a dashboard test on an empty
     * table exercises none of the arithmetic — which is how a sum reaching number_format()
     * as a string got past the suite.
     */
    public function test_dashboard_renders_the_coverage_widget_with_real_totals(): void
    {
        $post = Post::query()->published()->first();

        KeywordTarget::create([
            'keyword' => 'mapped with volume',
            'search_volume' => 2900,
            'difficulty' => 16,
            'targetable_type' => $post->getMorphClass(),
            'targetable_id' => $post->getKey(),
        ]);
        KeywordTarget::create(['keyword' => 'winnable gap', 'search_volume' => 400, 'difficulty' => 12]);
        // No volume recorded at all: SUM() returns null rather than a number.
        KeywordTarget::create(['keyword' => 'gap without volume', 'difficulty' => 55]);

        $admin = User::where('email', 'admin@marrakech.test')->firstOrFail();

        $this->actingAs($admin)->get('/admin')->assertOk();

        $stats = $this->widgetStats();

        $this->assertStringContainsString('2,900', $stats, 'covered volume should be formatted');
        $this->assertStringContainsString('400', $stats, 'gap volume should be formatted');
    }

    /** Renders the widget on its own so the assertions read against its real output. */
    private function widgetStats(): string
    {
        return Livewire::actingAs(User::where('email', 'admin@marrakech.test')->firstOrFail())
            ->test(KeywordCoverage::class)
            ->assertOk()
            ->html();
    }

    public function test_page_label_does_not_lie_when_the_relation_is_not_loaded(): void
    {
        $post = Post::query()->published()->first();

        KeywordTarget::create([
            'keyword' => 'unloaded relation',
            'targetable_type' => $post->getMorphClass(),
            'targetable_id' => $post->getKey(),
        ]);

        // Fetched without eager loading — must not claim the keyword is an unmapped gap,
        // and must not blow up trying to lazy load.
        $fresh = KeywordTarget::query()->where('keyword', 'unloaded relation')->first();

        $this->assertTrue($fresh->isMapped());
        $this->assertStringNotContainsString('gap', $fresh->pageLabel());
        $this->assertNull($fresh->pageUrl());
    }
}
