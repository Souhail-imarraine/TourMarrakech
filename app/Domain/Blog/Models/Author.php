<?php

declare(strict_types=1);

namespace App\Domain\Blog\Models;

use App\Domain\Shared\Concerns\FlattensTranslations;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Translatable\HasTranslations;

class Author extends Model
{
    use FlattensTranslations;
    use HasTranslations;
    use SoftDeletes;

    protected $guarded = ['id'];

    public array $translatable = ['bio', 'credentials'];

    protected function casts(): array
    {
        return ['social_links' => 'array', 'is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $author): void {
            $author->slug = $author->slug ?: Str::slug($author->name);
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }
}
