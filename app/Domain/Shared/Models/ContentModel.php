<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use App\Domain\Shared\Concerns\Auditable;
use App\Domain\Shared\Concerns\FlattensTranslations;
use App\Domain\Shared\Concerns\HasFaqs;
use App\Domain\Shared\Concerns\HasSeo;
use App\Domain\Shared\Concerns\HasTaxonomy;
use App\Domain\Shared\Concerns\Publishable;
use App\Support\ResponsiveImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Translatable\HasTranslations;

/**
 * Base class for every tourism content type.
 *
 * Its purpose is to let the rest of the application stop caring which type it is
 * holding: cards, search, sitemaps, breadcrumbs, JSON-LD and the internal-linking
 * engine all work against this contract, so adding an eighth content type does not
 * mean touching any of them.
 *
 * Geography is deliberately not included here: blog posts have no coordinates, and a
 * location() relation on a table without location_id would blow up the moment anything
 * eager-loaded it. Types that are placed in the world add the HasGeo concern themselves.
 */
abstract class ContentModel extends Model implements HasMedia
{
    use Auditable;
    use FlattensTranslations;
    use HasFaqs;
    use HasSeo;
    use HasTaxonomy;
    use HasTranslations;
    use InteractsWithMedia;
    use Publishable;
    use SoftDeletes;

    /** Short machine key for this type ("activity", "place"…). Used in URLs, morph maps and filters. */
    abstract public function contentType(): string;

    /** Canonical public URL for this item. */
    abstract public function url(): string;

    /** Human label for the type, shown on cards and breadcrumbs. */
    public function typeLabel(): string
    {
        return Str::headline($this->contentType());
    }

    /**
     * Relations a card needs in order to render this model.
     *
     * Anything that renders a mixed list of content types — search, related content,
     * neighbourhood pages — asks the model what to eager-load instead of guessing, so a
     * new content type cannot introduce an N+1 in code that predates it.
     *
     * @return list<string>
     */
    public function cardRelations(): array
    {
        // categories.parent is included because the card badge shows the top-level
        // category, and resolving that per card would otherwise be an N+1.
        return ['location', 'categories.parent'];
    }

    /**
     * The small grey line under a card title ("Historical Palace", "Walking Tour").
     *
     * Distinct from the badge, which shows the broad category. This is the specific
     * descriptor, so the two lines say different things rather than repeating.
     */
    public function cardSubtitle(): ?string
    {
        $category = $this->relationLoaded('categories') ? $this->primaryCategory() : null;

        return $category?->getTranslation('name', app()->getLocale(), true);
    }

    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            $model->slug = $model->slug ?: static::uniqueSlug($model->translatedTitle());
            $model->search_text = $model->buildSearchText();
        });
    }

    /**
     * Slug derived from the English title, since English is the primary SEO language
     * and slugs must stay stable when other locales are added later.
     */
    protected static function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $suffix = 2;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }

    /**
     * Denormalised haystack for the FULLTEXT index.
     *
     * Written on every save rather than computed by a generated column: MariaDB 10.4
     * crashes when a FULLTEXT index is attached to a generated column.
     */
    protected function buildSearchText(): string
    {
        $parts = [];

        foreach ($this->searchableAttributes() as $attribute) {
            $value = $this->getAttribute($attribute);

            if (is_array($value)) {
                $value = implode(' ', array_filter($value, 'is_scalar'));
            }

            if (is_string($value) && $value !== '') {
                $parts[] = strip_tags($value);
            }
        }

        return Str::limit(trim(preg_replace('/\s+/', ' ', implode(' ', $parts)) ?? ''), 60000, '');
    }

    /** @return list<string> */
    protected function searchableAttributes(): array
    {
        return ['title', 'short_description', 'description'];
    }

    public function translatedTitle(?string $locale = null): string
    {
        return (string) $this->getTranslation('title', $locale ?? app()->getLocale(), true);
    }

    /**
     * Single accessor the templates use, so they never have to know whether an image
     * came from an admin upload or a seeded path.
     */
    public function featuredImageUrl(string $conversion = ''): ?string
    {
        $media = $this->getFirstMedia('featured');

        if ($media instanceof Media) {
            return $conversion !== '' && $media->hasGeneratedConversion($conversion)
                ? $media->getUrl($conversion)
                : $media->getUrl();
        }

        return $this->featured_image ? asset($this->featured_image) : null;
    }

    /**
     * Responsive sources for the featured image, when variants have been generated.
     *
     * Returns null for media-library uploads (they carry their own conversions) and for
     * images not yet processed by `images:variants`, so a template can always fall back to
     * the single URL rather than rendering a broken srcset.
     */
    public function featuredImageSrcset(): ?string
    {
        if ($this->getFirstMedia('featured') !== null) {
            return null;
        }

        return ResponsiveImage::srcset($this->featured_image);
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('featured')->singleFile();
        $this->addMediaCollection('gallery');
    }

    /**
     * Responsive derivatives (master prompt §21). WebP only: GD reports AVIF support
     * on this machine, but encoding AVIF through GD is slow enough to stall admin
     * uploads, so AVIF is left to the CDN/build step rather than request time.
     */
    public function registerMediaConversions(?Media $media = null): void
    {
        foreach (['thumb' => 400, 'small' => 600, 'medium' => 900, 'large' => 1400] as $name => $width) {
            $this->addMediaConversion($name)
                ->width($width)
                ->format('webp')
                ->quality(82)
                ->nonQueued();
        }
    }
}
