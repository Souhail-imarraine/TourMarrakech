<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

use App\Domain\Seo\Models\SeoMetadata;
use Illuminate\Database\Eloquent\Relations\MorphOne;

/**
 * Attaches the editable SEO record to a model.
 *
 * Nothing here decides what actually gets rendered — SeoResolver merges this record
 * over model-derived defaults, so a missing row still produces a complete head.
 */
trait HasSeo
{
    public function seo(): MorphOne
    {
        return $this->morphOne(SeoMetadata::class, 'seoable');
    }

    /** The schema.org type this model emits unless an editor overrides it. */
    public function defaultSchemaType(): string
    {
        return 'WebPage';
    }
}
