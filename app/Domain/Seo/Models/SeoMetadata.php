<?php

declare(strict_types=1);

namespace App\Domain\Seo\Models;

use App\Domain\Shared\Concerns\FlattensTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Spatie\Translatable\HasTranslations;

/**
 * Editor overrides for a single page's metadata.
 *
 * Every field is optional. SeoResolver layers this over model-derived defaults, so an
 * empty row is harmless and a page can never ship without a title, description or
 * canonical.
 */
class SeoMetadata extends Model
{
    use FlattensTranslations;
    use HasTranslations;

    protected $table = 'seo_metadata';

    protected $guarded = ['id'];

    public array $translatable = [
        'title', 'description', 'og_title', 'og_description', 'twitter_title', 'twitter_description',
    ];

    protected function casts(): array
    {
        return [
            'allow_indexing' => 'boolean',
            'allow_following' => 'boolean',
            'seo_score' => 'integer',
            'seo_score_report' => 'array',
        ];
    }

    public function seoable(): MorphTo
    {
        return $this->morphTo();
    }

    public function robotsDirective(): string
    {
        return implode(', ', [
            $this->allow_indexing ? 'index' : 'noindex',
            $this->allow_following ? 'follow' : 'nofollow',
        ]);
    }
}
