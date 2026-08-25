<?php

declare(strict_types=1);

namespace App\Domain\Shared\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;

/**
 * One recorded change. Append-only: entries are never edited, which is the entire point
 * of an audit trail.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }

    /** A one-line summary for the dashboard activity feed. */
    public function summary(): string
    {
        $who = $this->user_name ?: 'System';
        $what = Str::headline(class_basename(
            Relation::getMorphedModel($this->auditable_type)
                ?? $this->auditable_type
        ));

        return "{$who} {$this->event} {$what} #{$this->auditable_id}";
    }

    /** @return list<string> */
    public function changedFields(): array
    {
        return array_keys($this->changes ?? []);
    }
}
