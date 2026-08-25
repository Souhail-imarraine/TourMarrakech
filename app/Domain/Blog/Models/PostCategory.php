<?php

declare(strict_types=1);

namespace App\Domain\Blog\Models;

use App\Domain\Seo\Models\SeoMetadata;
use App\Domain\Shared\Concerns\FlattensTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class PostCategory extends Model
{
    use FlattensTranslations;
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['name', 'description'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'position' => 'integer'];
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMetadata::class, 'seoable');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function url(): string
    {
        return route('blog.category', $this->slug);
    }

    /**
     * id => slug for every category, cached for the request.
     *
     * Lets Post::url() build a URL without touching its category relation. Cleared by
     * the saved/deleted hooks below so a renamed category cannot leave stale URLs behind.
     *
     * @return array<int, string>
     */
    public static function slugMap(): array
    {
        return cache()->remember(
            'blog:category-slugs',
            3600,
            fn (): array => static::query()->pluck('slug', 'id')->all()
        );
    }

    protected static function booted(): void
    {
        static::saving(function (self $category): void {
            $category->slug = $category->slug ?: Str::slug((string) $category->getTranslation('name', 'en', true));
        });

        static::saved(fn () => cache()->forget('blog:category-slugs'));
        static::deleted(fn () => cache()->forget('blog:category-slugs'));
    }
}
