<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vente extends Model
{
    use HasFactory;

    protected $table = 'ventes';

    protected $fillable = [
        'numero', 'client_id', 'magasin_id', 'user_id',
        'statut', 'montant_ht', 'remise', 'montant_total',
        'montant_paye', 'date_vente', 'notes',
    ];

    protected $casts = [
        'date_vente'    => 'date',
        'montant_ht'    => 'decimal:2',
        'montant_total' => 'decimal:2',
        'montant_paye'  => 'decimal:2',
        'remise'        => 'decimal:2',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function magasin(): BelongsTo
    {
        return $this->belongsTo(Magasin::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lignes(): HasMany
    {
        return $this->hasMany(LigneVente::class);
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    public function getResteAPayer(): float
    {
        return max(0, $this->montant_total - $this->montant_paye);
    }

    public function isPayee(): bool
    {
        return $this->montant_paye >= $this->montant_total;
    }

    /**
     * Ristourne calculée par paliers sur le montant total.
     * Paliers (FCFA) : <50k→0% | 50k-150k→2% | 150k-500k→5% | >500k→10%
     */
    public function getRistourne(): array
    {
        $paliers = [
            ['min' => 500_000, 'taux' => 10],
            ['min' => 150_000, 'taux' =>  5],
            ['min' =>  50_000, 'taux' =>  2],
            ['min' =>       0, 'taux' =>  0],
        ];

        $taux = 0;
        foreach ($paliers as $palier) {
            if ($this->montant_total >= $palier['min']) {
                $taux = $palier['taux'];
                break;
            }
        }

        return [
            'taux'    => $taux,
            'montant' => (int) round($this->montant_total * $taux / 100),
        ];
    }
}
