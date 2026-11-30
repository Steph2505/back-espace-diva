<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Client extends Model
{
    use HasFactory;

    protected $table = 'clients';

    protected $fillable = [
        'nom', 'prenom', 'telephone', 'email',
        'adresse', 'type_client', 'magasin_id', 'taux_ristourne',
    ];

    protected $casts = [
        'taux_ristourne' => 'decimal:2',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function magasin(): BelongsTo
    {
        return $this->belongsTo(Magasin::class);
    }

    public function ventes(): HasMany
    {
        return $this->hasMany(Vente::class);
    }

    // ─── Accesseurs financiers ────────────────────────────────────────────────

    /**
     * Montant total des ventes validées.
     */
    public function getTotalAchatsAttribute(): float
    {
        return (float) $this->ventes()->where('statut', 'validée')->sum('montant_total');
    }

    /**
     * Montant total payé par le client (somme des paiements sur ses ventes).
     */
    public function getTotalPayeAttribute(): float
    {
        return (float) Paiement::whereIn(
            'vente_id',
            $this->ventes()->pluck('id')
        )->sum('montant');
    }

    /**
     * Solde du client.
     * Négatif = dette client envers l'entreprise.
     * Positif = avoir de l'entreprise envers le client (il a trop payé).
     */
    public function getSoldeAttribute(): float
    {
        return round($this->total_paye - $this->total_achats, 2);
    }

    /**
     * Dette du client (solde négatif → montant dû).
     */
    public function getDetteTotaleAttribute(): float
    {
        $solde = $this->solde;
        return $solde < 0 ? abs($solde) : 0.0;
    }

    /**
     * Avoir de l'entreprise envers le client (solde positif).
     */
    public function getAvoirAttribute(): float
    {
        $solde = $this->solde;
        return $solde > 0 ? $solde : 0.0;
    }

    /**
     * Ristourne calculée sur le total des achats.
     */
    public function getRistourneAttribute(): float
    {
        return round($this->total_achats * ($this->taux_ristourne / 100), 2);
    }

    /**
     * Nombre de ventes validées.
     */
    public function getNbVentesAttribute(): int
    {
        return $this->ventes()->where('statut', 'validée')->count();
    }

    /**
     * Raison pour laquelle le client ne peut pas être supprimé (null = suppression possible).
     * Un client qui a des ventes (quel que soit leur statut) est conservé : sa suppression
     * effacerait le client de l'historique de ces ventes.
     */
    public function deleteBlocker(): ?string
    {
        $n = $this->ventes_count ?? $this->ventes()->count();

        return $n > 0
            ? 'Ce client a déjà ' . $n . ' vente' . ($n > 1 ? 's' : '') . ' : il ne peut pas être supprimé.'
            : null;
    }
}
