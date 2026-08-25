<?php

namespace App\Models;

use App\Domain\Partners\Models\Partner;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Gate for the admin panel itself.
     *
     * Membership of any staff role is the requirement — what a user can then do inside
     * the panel is decided per-resource by policies, not here.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        // The partner portal and the staff admin are different audiences: a partner must
        // never reach the admin, and staff have no business in a partner's portal unless
        // they are actually attached to that partner.
        if ($panel->getId() === 'partner') {
            return $this->hasRole('partner') && $this->partners()->exists();
        }

        return $this->hasAnyRole(['admin', 'editor', 'author', 'moderator']);
    }

    /** The partner this user acts for; the portal scopes everything to it. */
    public function currentPartner(): ?Partner
    {
        return $this->partners()->first();
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    /**
     * Partner organisations this user acts for (master prompt §16).
     *
     * Many-to-many because a riad often has both an owner and a manager, and one person
     * may represent more than one business.
     */
    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class)->withPivot('role')->withTimestamps();
    }

    public function isPartner(): bool
    {
        return $this->hasRole('partner');
    }
}
