<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Runtime switches an editor can flip without a deploy.
 *
 * Only for settings that genuinely need to change while the site is live. Anything an
 * editor will never touch belongs in config/, which is cheaper to read and version
 * controlled.
 */
class Setting extends Model
{
    /** Whether travellers can reach the booking and payment flow at all. */
    public const BOOKINGS_ENABLED = 'bookings_enabled';

    protected $primaryKey = 'key';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['key', 'value'];

    protected $casts = ['value' => 'array'];

    /**
     * Values are wrapped in an array before casting, because the json column cannot hold a
     * bare scalar on every driver and a raw `false` would be indistinguishable from absent.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $stored = Cache::rememberForever(
            self::cacheKey($key),
            fn () => self::query()->find($key)?->value ?? ['missing' => true],
        );

        return $stored['missing'] ?? false ? $default : $stored['v'];
    }

    public static function put(string $key, mixed $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => ['v' => $value]]);

        Cache::forget(self::cacheKey($key));
    }

    public static function bookingsEnabled(): bool
    {
        // Off until there is enough traffic — and enough partners — to service bookings.
        return (bool) self::get(self::BOOKINGS_ENABLED, false);
    }

    private static function cacheKey(string $key): string
    {
        return "setting:{$key}";
    }
}
