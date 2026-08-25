<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Attribution for one stored image file, keyed by its public path.
 */
class ImageCredit extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['requires_attribution' => 'boolean'];
    }

    /**
     * Credits for a set of paths, resolved in one query and cached.
     *
     * Detail pages ask for a single path, but listing pages would otherwise ask once per
     * card, so the whole map is loaded and shared for the request.
     *
     * @return array<string, self>
     */
    public static function map(): array
    {
        return once(fn (): array => static::query()->get()->keyBy('path')->all());
    }

    public static function forPath(?string $path): ?self
    {
        return $path === null ? null : (static::map()[$path] ?? null);
    }

    /** A single-line credit in the form the common licences expect. */
    public function line(): string
    {
        return trim(collect([
            $this->title,
            $this->author ? "by {$this->author}" : null,
            $this->licence,
        ])->filter()->implode(' · '));
    }
}
