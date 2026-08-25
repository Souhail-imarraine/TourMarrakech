<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;

/**
 * One saved item belonging to a signed-in visitor.
 */
class Favorite extends Model
{
    protected $guarded = ['id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function favoritable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Adds the given "type:id" keys to a user's list, ignoring anything that is not a
     * real content type or is already saved.
     *
     * Used both by the toggle endpoint and by the merge that runs at login, which is why
     * it is written to be idempotent rather than assuming a clean slate.
     *
     * @param  list<string>  $keys
     * @return int Number newly added.
     */
    public static function addKeys(User $user, array $keys): int
    {
        $added = 0;

        foreach (array_unique($keys) as $key) {
            [$type, $id] = array_pad(explode(':', trim((string) $key), 2), 2, null);

            if ($type === null || ! ctype_digit((string) $id)) {
                continue;
            }

            $class = Relation::getMorphedModel($type);

            if ($class === null || ! is_subclass_of($class, ContentModel::class)) {
                continue;
            }

            // Only save things that actually exist and are published, so a stale
            // localStorage entry cannot resurrect deleted content.
            if (! $class::query()->published()->whereKey((int) $id)->exists()) {
                continue;
            }

            $created = static::firstOrCreate([
                'user_id' => $user->getKey(),
                'favoritable_type' => $type,
                'favoritable_id' => (int) $id,
            ]);

            if ($created->wasRecentlyCreated) {
                $added++;
            }
        }

        return $added;
    }

    /** @return list<string> "type:id" keys, the same shape localStorage uses. */
    public static function keysFor(User $user): array
    {
        return static::query()
            ->where('user_id', $user->getKey())
            ->get(['favoritable_type', 'favoritable_id'])
            ->map(fn (self $f): string => $f->favoritable_type.':'.$f->favoritable_id)
            ->all();
    }
}
