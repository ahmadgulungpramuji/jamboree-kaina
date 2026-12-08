<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'school_id', 'phone', 'google_id', 'avatar_url', 'email_verified_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Keep Spatie roles bound to the web guard even when authenticating via the admin guard.
     */
    protected string $guard_name = 'web';

    /**
     * Determine if user can access the given Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() === 'admin') {
            return $this->isAdmin();
        }

        return true;
    }

    /**
     * Determine if the user has an admin or committee role.
     */
    public function isAdmin(): bool
    {
        return $this->hasAnyRole([
            UserRole::SUPER_ADMIN->value,
            UserRole::COMMITTEE->value,
        ]);
    }

    /**
     * Determine if the user is strictly a school registrant (non-admin).
     */
    public function isRegistrant(): bool
    {
        return $this->hasRole(UserRole::REGISTRANT->value) && ! $this->isAdmin();
    }

    /**
     * @return BelongsTo<School, $this>
     */
    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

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
     * Check if the user has a local password set.
     */
    public function hasPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }
}
