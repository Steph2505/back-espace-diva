<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Approvisionnement extends Model
{
    use HasFactory;

    protected $table = 'approvisionnements';

    protected $fillable = [
        'numero', 'fournisseur_id', 'magasin_id', 'user_id',
        'statut', 'montant_total', 'date_commande', 'date_reception', 'notes',
    ];

    protected $casts = [
        'date_commande'  => 'date',
        'date_reception' => 'date',
        'montant_total'  => 'decimal:2',
    ];

    public function fournisseur(): BelongsTo
    {
        return $this->belongsTo(Fournisseur::class);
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
        return $this->hasMany(LigneApprovisionnement::class);
    }
}
