<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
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
