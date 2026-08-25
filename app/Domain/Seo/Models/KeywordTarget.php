<?php

declare(strict_types=1);

namespace App\Domain\Seo\Models;

use App\Domain\Seo\Observers\KeywordTargetObserver;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * One keyword the site is trying to rank for.
 */
#[ObservedBy(KeywordTargetObserver::class)]
class KeywordTarget extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'search_volume' => 'integer',
            'difficulty' => 'integer',
            'cpc' => 'decimal:2',
            'is_primary' => 'boolean',
            'position' => 'integer',
            'position_checked_at' => 'datetime',
        ];
    }

    public function targetable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Keywords with no page behind them — the content gaps worth writing next.
     *
     * A keyword pointing at a named route counts as mapped: the highest-volume terms
     * belong to listing pages, which are routes rather than records.
     */
    public function scopeUnmapped(Builder $query): Builder
    {
        return $query->whereNull('targetable_type')->whereNull('route_name');
    }

    public function scopeMapped(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereNotNull('targetable_type')
            ->orWhereNotNull('route_name'));
    }

    public function isMapped(): bool
    {
        return $this->targetable_type !== null || $this->route_name !== null;
    }

    /**
     * The related page, but only when it has already been eager-loaded.
     *
     * These accessors are called once per row when the admin table renders, so touching
     * the relation directly would be an N+1 — and with lazy loading disabled outside
     * production it throws instead of quietly being slow. Callers are expected to
     * `with('targetable')`; this keeps a missed eager-load from taking the page down.
     */
    private function loadedTargetable(): ?Model
    {
        return $this->relationLoaded('targetable') ? $this->targetable : null;
    }

    /** Where this keyword's page actually lives, for the admin listing. */
    public function pageLabel(): string
    {
        if ($this->route_name !== null) {
            return $this->pageUrl() ?? $this->route_name;
        }

        if ($this->targetable_type === null) {
            return '— gap —';
        }

        // Falls back to the morph reference rather than claiming the keyword is unmapped,
        // which would be a lie if the relation simply was not loaded.
        return $this->loadedTargetable()?->slug ?? "{$this->targetable_type} #{$this->targetable_id}";
    }

    public function pageUrl(): ?string
    {
        if ($this->route_name !== null) {
            return Route::has($this->route_name)
                ? route($this->route_name)
                : null;
        }

        $page = $this->loadedTargetable();

        return $page !== null && method_exists($page, 'url') ? $page->url() : null;
    }

    /**
     * Ordered by how much traffic is realistically winnable: volume weighted against
     * difficulty, so a 2,900-volume keyword at KD 16 outranks a 5,000-volume one at KD 70.
     *
     * Deliberately crude — it is a sorting aid for a human, not a prediction.
     */
    public function scopeByOpportunity(Builder $query): Builder
    {
        return $query->orderByRaw(
            'COALESCE(search_volume, 0) / GREATEST(COALESCE(difficulty, 50), 1) DESC'
        );
    }

    public function opportunityScore(): float
    {
        return round(($this->search_volume ?? 0) / max($this->difficulty ?? 50, 1), 1);
    }

    /** Difficulty banding, matching how research tools present it. */
    public function difficultyLabel(): string
    {
        return match (true) {
            $this->difficulty === null => 'unknown',
            $this->difficulty <= 14 => 'very easy',
            $this->difficulty <= 29 => 'easy',
            $this->difficulty <= 49 => 'possible',
            $this->difficulty <= 69 => 'difficult',
            default => 'very hard',
        };
    }

    /**
     * Parses a pasted export from SEMrush, Ahrefs or a spreadsheet.
     *
     * Accepts tab, comma or multiple-space separated columns in the order
     * keyword / volume / difficulty, and tolerates the "2.9K" and "16%" formatting those
     * tools use — because the realistic workflow is somebody pasting straight out of the
     * tool, not hand-cleaning a CSV first.
     *
     * @return list<array{keyword: string, search_volume: int|null, difficulty: int|null}>
     */
    public static function parseExport(string $raw): array
    {
        $rows = [];

        foreach (preg_split('/\R/', trim($raw)) ?: [] as $line) {
            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $parts = preg_split('/\t|,(?=\s*\S)|\s{2,}/', $line) ?: [];
            $parts = array_values(array_filter(array_map('trim', $parts), fn ($p) => $p !== ''));

            $keyword = Str::lower($parts[0] ?? '');

            // Skip header rows and anything without a real phrase.
            if ($keyword === '' || in_array($keyword, ['keyword', 'keywords'], true)) {
                continue;
            }

            $rows[] = [
                'keyword' => $keyword,
                'search_volume' => isset($parts[1]) ? self::parseVolume($parts[1]) : null,
                'difficulty' => isset($parts[2]) ? self::parseDifficulty($parts[2]) : null,
            ];
        }

        return $rows;
    }

    /** "2.9K" → 2900, "22.4K" → 22400, "1.2M" → 1200000. */
    private static function parseVolume(string $value): ?int
    {
        $value = str_replace([',', ' '], '', trim($value));

        if (! preg_match('/^([\d.]+)\s*([km])?$/i', $value, $m)) {
            return null;
        }

        $number = (float) $m[1];

        return (int) round(match (Str::lower($m[2] ?? '')) {
            'k' => $number * 1000,
            'm' => $number * 1_000_000,
            default => $number,
        });
    }

    private static function parseDifficulty(string $value): ?int
    {
        $value = trim(str_replace('%', '', $value));

        return is_numeric($value) ? (int) min(100, max(0, (int) round((float) $value))) : null;
    }
}
