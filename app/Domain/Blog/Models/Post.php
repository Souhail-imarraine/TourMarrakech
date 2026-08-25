<?php

declare(strict_types=1);

namespace App\Domain\Blog\Models;

use App\Domain\Shared\Models\ContentModel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A blog article or travel guide.
 *
 * Pillar/supporting structure (master prompt §41) is modelled explicitly: a pillar
 * carries is_pillar, and its cluster articles point back via pillar_id. That lets the
 * linking engine build the hub-and-spoke internal links reliably rather than guessing.
 */
class Post extends ContentModel
{
    protected $guarded = ['id'];

    public array $translatable = ['title', 'excerpt', 'body'];

    protected function casts(): array
    {
        return [
            'sources' => 'array',
            'is_pillar' => 'boolean',
            'is_featured' => 'boolean',
            'verified_at' => 'date',
            'published_at' => 'datetime',
            'content_updated_at' => 'datetime',
            'reading_minutes' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        parent::booted();

        static::saving(function (self $post): void {
            $post->reading_minutes = $post->estimateReadingMinutes();
        });
    }

    public function contentType(): string
    {
        return 'post';
    }

    /**
     * Blog URLs nest under their category, per master prompt §9.
     *
     * The category slug is read from a cached id→slug map rather than the relation.
     * Every card, sitemap entry and related-content block calls this, and requiring the
     * relation to be eager-loaded everywhere made a lazy-load violation one forgotten
     * `with()` away. There are a handful of categories, so one cached lookup serves the
     * whole request.
     */
    public function url(): string
    {
        $slug = $this->relationLoaded('category')
            ? $this->category?->slug
            : PostCategory::slugMap()[$this->post_category_id] ?? null;

        return route('blog.show', [
            'category' => $slug ?? 'guides',
            'post' => $this->slug,
        ]);
    }

    public function defaultSchemaType(): string
    {
        return 'BlogPosting';
    }

    /** Posts have no location; their cards show the category badge and byline instead. */
    public function cardRelations(): array
    {
        return ['category', 'author'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(PostCategory::class, 'post_category_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(Author::class);
    }

    public function pillar(): BelongsTo
    {
        return $this->belongsTo(self::class, 'pillar_id');
    }

    public function supportingPosts(): HasMany
    {
        return $this->hasMany(self::class, 'pillar_id');
    }

    public function scopePillars(Builder $query): Builder
    {
        return $query->where('is_pillar', true);
    }

    protected function searchableAttributes(): array
    {
        return ['title', 'excerpt', 'body'];
    }

    /** 200 words per minute, rounded up, minimum one. */
    protected function estimateReadingMinutes(): int
    {
        $text = strip_tags((string) $this->getTranslation('body', 'en', true));

        return max(1, (int) ceil(Str::wordCount($text) / 200));
    }

    /**
     * The article body with slug ids injected into its h2/h3 tags.
     *
     * Editors write plain headings; the anchors the table of contents links to are added
     * here so the two can never drift apart. Any heading that already carries an id is
     * left alone.
     */
    public function renderedBody(?string $locale = null): string
    {
        $body = (string) $this->getTranslation('body', $locale ?? app()->getLocale(), true);

        if ($body === '') {
            return '';
        }

        return preg_replace_callback(
            '/<h([23])(?![^>]*\bid=)([^>]*)>(.*?)<\/h\1>/is',
            static function (array $match): string {
                $id = Str::slug(trim(strip_tags($match[3])));

                return "<h{$match[1]}{$match[2]} id=\"{$id}\">{$match[3]}</h{$match[1]}>";
            },
            $body
        ) ?? $body;
    }

    /**
     * Headings lifted from the rendered body for the table of contents (§26).
     *
     * @return list<array{id: string, text: string, level: int}>
     */
    public function tableOfContents(?string $locale = null): array
    {
        $body = (string) $this->getTranslation('body', $locale ?? app()->getLocale(), true);

        if ($body === '' || ! preg_match_all('/<h([23])[^>]*>(.*?)<\/h\1>/is', $body, $matches, PREG_SET_ORDER)) {
            return [];
        }

        return array_map(static function (array $match): array {
            $text = trim(strip_tags($match[2]));

            return ['id' => Str::slug($text), 'text' => $text, 'level' => (int) $match[1]];
        }, $matches);
    }
}
