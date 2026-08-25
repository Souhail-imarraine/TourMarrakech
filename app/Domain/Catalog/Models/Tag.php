<?php

declare(strict_types=1);

namespace App\Domain\Catalog\Models;

use App\Domain\Shared\Concerns\FlattensTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Tag extends Model
{
    use FlattensTranslations;
    use HasTranslations;

    protected $guarded = ['id'];

    public array $translatable = ['name'];

    protected static function booted(): void
    {
        static::saving(function (self $tag): void {
            $tag->slug = $tag->slug ?: Str::slug((string) $tag->getTranslation('name', 'en', true));
        });
    }
}
