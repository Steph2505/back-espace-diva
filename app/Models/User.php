<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'users';

    protected $guarded = ['id'];

    protected $fillable = [
        'name', 'first_name', 'last_name', 'email', 'password',
        'phone', 'profil_id', 'status', 'magasin_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password'          => 'hashed',
        'status'            => 'boolean',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function profils(): BelongsTo
    {
        return $this->belongsTo(Profil::class, 'profil_id');
    }

    public function access_rights(): BelongsToMany
    {
        return $this->belongsToMany(Access_right::class);
    }

    public function magasins(): BelongsToMany
    {
        return $this->belongsToMany(Magasin::class, 'user_magasin', 'user_id', 'magasin_id');
    }

    public function operations(): HasMany
    {
        return $this->hasMany(Operation::class, 'user_id');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'user_id');
    }

    public function ventes(): HasMany
    {
        return $this->hasMany(Vente::class, 'user_id');
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class, 'user_id');
    }

    // ─── Helpers de rôle ──────────────────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->profils?->code === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return $this->profils?->code === 'admin';
    }

    public function isGestionnaire(): bool
    {
        return $this->profils?->code === 'gestionnaire';
    }

    public function hasRole(string $role): bool
    {
        return $this->profils?->code === $role;
    }

    public function hasAnyRole(array $roles): bool
    {
        return in_array($this->profils?->code, $roles);
    }

    /**
     * Retourne les IDs des magasins accessibles.
     * Super admin → tous les magasins.
     */
    public function getMagasinsIds(): Collection
    {
        if ($this->isSuperAdmin()) {
            return Magasin::pluck('id');
        }

        return $this->magasins()->pluck('magasins.id');
    }

    /**
     * Vérifie si l'utilisateur peut accéder à un magasin donné.
     */
    public function canAccessMagasin(int $magasinId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return $this->magasins()->where('magasins.id', $magasinId)->exists();
    }

    // ─── Accesseurs ───────────────────────────────────────────────────────────

    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? $this->name ?? ''));
    }
}
