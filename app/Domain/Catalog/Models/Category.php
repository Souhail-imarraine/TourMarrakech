<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Seo\Models\SeoMetadata;
use App\Domain\Shared\Concerns\FlattensTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Category extends Model
{
    use FlattensTranslations;
    use HasTranslations;
    use SoftDeletes;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'short_description', 'description'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_nav' => 'boolean',
            'depth' => 'integer',
            'position' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $category): void {
            $category->slug = $category->slug ?: Str::slug((string) $category->getTranslation('name', 'en', true));
            // Kept in sync here so breadcrumbs and tree rendering never walk parents.
            $category->depth = $category->parent_id
                ? (int) (static::whereKey($category->parent_id)->value('depth') ?? 0) + 1
                : 0;
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMetadata::class, 'seoable');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id');
    }

    /**
     * Category URLs are namespaced by the type they classify, so an "Adventure"
     * activity category and an "Adventure" blog category never collide.
     */
    public function url(): string
    {
        return match ($this->type) {
            'blog' => route('blog.category', $this->slug),
            'tour' => route('tours.category', $this->slug),
            default => route('activities.category', $this->slug),
        };
    }

    /**
     * The top-level category this one belongs to, for card badges.
     *
     * Activities are filed under specific children ("Cooking Classes"), but a card badge
     * reads better as the broad family ("Food & Drink"). Uses the already-loaded parent
     * relation when present so this costs no extra query per card.
     */
    public function rootName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        $root = $this->relationLoaded('parent') && $this->parent !== null
            ? $this->parent
            : $this;

        return (string) $root->getTranslation('name', $locale, true);
    }

    public function rootAccentColour(): ?string
    {
        $root = $this->relationLoaded('parent') && $this->parent !== null ? $this->parent : $this;

        return $root->accent_colour ?? $this->accent_colour;
    }

    /**
     * The accent darkened until white text on it clears WCAG AA (4.5:1).
     *
     * The palette is picked for the pale icon-circle backgrounds, where the colours are
     * only ever a tint. Reused as-is behind white badge text, several of them measure
     * 2.2–4.2:1 and fail. Rather than flattening every badge to one colour and losing the
     * category signal, each accent is darkened by exactly as much as it needs — computed,
     * not eyeballed, so a new category colour cannot quietly reintroduce the problem.
     */
    public function badgeColour(): string
    {
        $accent = $this->rootAccentColour() ?? '#ef7c33';

        for ($step = 0; $step <= 12; $step++) {
            $candidate = $this->darken($accent, $step * 0.05);

            if ($this->contrastWithWhite($candidate) >= 4.5) {
                return $candidate;
            }
        }

        return '#0e1b2a';
    }

    private function darken(string $hex, float $amount): string
    {
        [$r, $g, $b] = $this->rgb($hex);
        $factor = 1 - $amount;

        return sprintf('#%02x%02x%02x', (int) round($r * $factor), (int) round($g * $factor), (int) round($b * $factor));
    }

    private function contrastWithWhite(string $hex): float
    {
        return 1.05 / ($this->relativeLuminance($hex) + 0.05);
    }

    /** WCAG 2.1 relative luminance. */
    private function relativeLuminance(string $hex): float
    {
        $channels = array_map(static function (int $value): float {
            $v = $value / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, $this->rgb($hex));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }

    /** @return array{int, int, int} */
    private function rgb(string $hex): array
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }

    public function rootIcon(): string
    {
        $root = $this->relationLoaded('parent') && $this->parent !== null ? $this->parent : $this;

        return $root->icon ?: 'all';
    }

    public function ancestors(): array
    {
        $chain = [];
        $node = $this->parent;

        while ($node !== null) {
            array_unshift($chain, $node);
            $node = $node->parent;
        }

        return $chain;
    }
}
