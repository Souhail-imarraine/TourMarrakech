<?php

declare(strict_types=1);

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Query-count budgets (master prompt §20, §45).
 *
 * These are regression guards, not micro-benchmarks: the numbers are generous, and the
 * point is that adding a card or a section cannot silently introduce a query per row.
 * Lazy loading is already an exception outside production, so an N+1 usually fails
 * loudly first — these budgets catch the eager-loaded-but-still-per-item cases.
 */
class QueryEfficiencyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    /** @return array{int, int} queries and status */
    private function measure(string $url): array
    {
        // Caches are warmed first so the budget reflects a steady-state request rather
        // than a cold one.
        $this->get($url);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $status = $this->get($url)->getStatusCode();
        $count = count(DB::getQueryLog());

        DB::disableQueryLog();

        return [$count, $status];
    }

    public function test_page_query_counts_stay_within_budget(): void
    {
        $budgets = [
            '/' => 15,
            '/things-to-do' => 25,
            '/places' => 25,
            '/blog' => 25,
            '/places/bahia-palace' => 40,
            '/blog/guides/marrakech-travel-guide' => 40,
        ];

        foreach ($budgets as $url => $budget) {
            [$queries, $status] = $this->measure($url);

            $this->assertSame(200, $status, "{$url} did not return 200");
            $this->assertLessThanOrEqual(
                $budget,
                $queries,
                "{$url} ran {$queries} queries, above its budget of {$budget}. Check for a missing eager load."
            );
        }
    }
}
