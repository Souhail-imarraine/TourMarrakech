<?php

declare(strict_types=1);

namespace App\Domain\Shared\Concerns;

use App\Domain\Shared\Models\AuditLog;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

/**
 * Records create, update and delete events against a model (master prompt §23).
 *
 * Only changed attributes are stored, and noisy or sensitive ones are excluded: logging
 * `search_text` on every save would bury the useful entries, and `password` must never be
 * written to a table people read.
 */
trait Auditable
{
    /** Attributes never worth recording, or never safe to record. */
    private const IGNORED = [
        'search_text', 'updated_at', 'created_at', 'remember_token', 'password',
        'total_minutes', 'estimated_cost', 'rating', 'review_count',
    ];

    public static function bootAuditable(): void
    {
        static::created(fn ($model) => $model->writeAuditLog('created', []));

        static::updated(function ($model): void {
            $changes = collect($model->getChanges())
                ->except(self::IGNORED)
                ->map(fn ($new, $key) => [
                    'from' => $model->getOriginal($key),
                    'to' => $new,
                ])
                ->all();

            // A save that only touched ignored columns is not an editorial event.
            if ($changes !== []) {
                $model->writeAuditLog('updated', $changes);
            }
        });

        static::deleted(fn ($model) => $model->writeAuditLog('deleted', []));
    }

    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable')->latest();
    }

    public function writeAuditLog(string $event, array $changes): void
    {
        $user = Auth::user();

        AuditLog::create([
            'user_id' => $user?->getKey(),
            'user_name' => $user?->name,
            'auditable_type' => $this->getMorphClass(),
            'auditable_id' => $this->getKey(),
            'event' => $event,
            'changes' => $changes !== [] ? $changes : null,
            'ip_address' => request()->ip(),
        ]);
    }
}
