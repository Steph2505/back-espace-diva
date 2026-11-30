<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransfertStock extends Model
{
    use HasFactory;

    protected $table = 'transferts_stock';

    protected $fillable = [
        'numero', 'article_id', 'magasin_source_id', 'magasin_destination_id',
        'quantite', 'statut', 'user_id', 'confirmed_by', 'confirmed_at', 'notes',
    ];

    protected $casts = [
        'confirmed_at' => 'datetime',
    ];

    // ─── Statuts ──────────────────────────────────────────────────────────────
    const STATUT_EN_ATTENTE = 'en_attente';
    const STATUT_CONFIRME   = 'confirmé';
    const STATUT_ANNULE     = 'annulé';

    // ─── Relations ────────────────────────────────────────────────────────────

    /**
     * Articles du transfert (un transfert peut en contenir plusieurs).
     */
    public function lignes(): HasMany
    {
        return $this->hasMany(LigneTransfertStock::class, 'transfert_stock_id');
    }

    /**
     * Ancien article unique (colonne conservée pour l'historique ; les lignes font foi).
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /** Quantité totale transférée (somme des lignes). */
    public function getQuantiteTotaleAttribute(): int
    {
        return (int) ($this->relationLoaded('lignes') ? $this->lignes->sum('quantite') : $this->lignes()->sum('quantite'));
    }

    public function magasinSource(): BelongsTo
    {
        return $this->belongsTo(Magasin::class, 'magasin_source_id');
    }

    public function magasinDestination(): BelongsTo
    {
        return $this->belongsTo(Magasin::class, 'magasin_destination_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
