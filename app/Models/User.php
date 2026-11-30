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
        return $this->belongsToMany(Access_right::class, 'user_access_rights', 'user_id', 'access_right_id');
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

    public function approvisionnements(): HasMany
    {
        return $this->hasMany(Approvisionnement::class, 'user_id');
    }

    public function transferts(): HasMany
    {
        return $this->hasMany(TransfertStock::class, 'user_id');
    }

    public function transfertsConfirmes(): HasMany
    {
        return $this->hasMany(TransfertStock::class, 'confirmed_by');
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class, 'user_id');
    }

    public function magasinsPossedes(): HasMany
    {
        return $this->hasMany(Magasin::class, 'user_id');
    }

    public function magasinsGeres(): HasMany
    {
        return $this->hasMany(Magasin::class, 'manager');
    }

    public function lignesOperation(): HasMany
    {
        return $this->hasMany(Line_operation::class, 'user_id');
    }

    /**
     * Compteurs d'activité à charger avec withCount() pour la liste (évite une requête par ligne).
     */
    public const ACTIVITY_COUNTS = [
        'ventes', 'paiements', 'approvisionnements', 'transferts', 'transfertsConfirmes',
        'mouvements', 'articles', 'magasinsPossedes', 'magasinsGeres', 'operations', 'lignesOperation',
    ];

    /**
     * Raison pour laquelle le compte ne peut pas être BLOQUÉ (null = possible). Activer est toujours permis.
     * Interdit de bloquer son propre compte ou le dernier super administrateur actif.
     *
     * @param int|null $activeSuperAdminCount nombre de super administrateurs actifs (passé par la liste)
     */
    public function statusBlocker(?int $actorId = null, ?int $activeSuperAdminCount = null): ?string
    {
        if (!$this->status) {
            return null; // déjà bloqué : on peut le réactiver
        }

        if ($actorId !== null && $actorId === $this->id) {
            return 'Vous ne pouvez pas bloquer votre propre compte.';
        }

        if ($this->isSuperAdmin()) {
            $activeSuperAdminCount ??= static::where('status', true)
                ->whereHas('profils', fn ($q) => $q->where('code', 'super_admin'))->count();
            if ($activeSuperAdminCount <= 1) {
                return 'Impossible de bloquer le dernier super administrateur actif.';
            }
        }

        return null;
    }

    /**
     * Raison pour laquelle le compte ne peut pas être supprimé (null = suppression possible).
     *
     * - on ne supprime pas son propre compte ni le dernier super administrateur ;
     * - un utilisateur qui a une activité (ventes, paiements, approvisionnements, transferts, mouvements…)
     *   est conservé : ces données sont supprimées en cascade avec lui. On peut le bloquer à la place.
     *
     * @param int|null $actorId         utilisateur connecté (pour interdire l'auto-suppression)
     * @param int|null $superAdminCount nombre de super administrateurs (passé par la liste pour éviter une requête par ligne)
     */
    public function deleteBlocker(?int $actorId = null, ?int $superAdminCount = null): ?string
    {
        if ($actorId !== null && $actorId === $this->id) {
            return 'Vous ne pouvez pas supprimer votre propre compte.';
        }

        if ($this->isSuperAdmin()) {
            $superAdminCount ??= static::whereHas('profils', fn ($q) => $q->where('code', 'super_admin'))->count();
            if ($superAdminCount <= 1) {
                return 'Impossible de supprimer le dernier super administrateur.';
            }
        }

        $n = fn (string $relation, string $attr) => $this->{$attr} ?? $this->{$relation}()->count();
        $plural = fn (int $c, string $word) => $c . ' ' . $word . ($c > 1 ? 's' : '');

        $ventes  = $n('ventes', 'ventes_count');
        $paie    = $n('paiements', 'paiements_count');
        $appros  = $n('approvisionnements', 'approvisionnements_count');
        $transf  = $n('transferts', 'transferts_count') + $n('transfertsConfirmes', 'transferts_confirmes_count');
        $mouvts  = $n('mouvements', 'mouvements_count');
        $arts    = $n('articles', 'articles_count');
        $mags    = $n('magasinsPossedes', 'magasins_possedes_count') + $n('magasinsGeres', 'magasins_geres_count');
        $ops     = $n('operations', 'operations_count') + $n('lignesOperation', 'lignes_operation_count');

        $parts = [];
        if ($ventes > 0) $parts[] = $plural($ventes, 'vente');
        if ($paie > 0)   $parts[] = $plural($paie, 'paiement');
        if ($appros > 0) $parts[] = $plural($appros, 'approvisionnement');
        if ($transf > 0) $parts[] = $plural($transf, 'transfert');
        if ($arts > 0)   $parts[] = $arts . ' article' . ($arts > 1 ? 's créés' : ' créé');
        if ($mags > 0)   $parts[] = $plural($mags, 'magasin') . ' lié' . ($mags > 1 ? 's' : '');
        if ($ops > 0)    $parts[] = $plural($ops, 'opération');
        if (!$parts && $mouvts > 0) $parts[] = $plural($mouvts, 'mouvement') . ' de stock';

        return $parts
            ? 'Cet utilisateur a déjà une activité (' . implode(', ', $parts) . '). Vous pouvez le bloquer à la place.'
            : null;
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

    /**
     * Vérifie si l'utilisateur possède un droit d'accès donné (table user_access_rights).
     * Le super_admin passe toujours.
     */
    public function hasRight(string $code): bool
    {
        if ($this->isSuperAdmin()) return true;

        if (!$this->relationLoaded('access_rights')) {
            $this->load('access_rights');
        }

        return $this->access_rights->pluck('code')->contains($code);
    }

    // ─── Accesseurs ───────────────────────────────────────────────────────────

    public function getFullNameAttribute(): string
    {
        return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? $this->name ?? ''));
    }
}
