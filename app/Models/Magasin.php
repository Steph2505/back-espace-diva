<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Article;

class Magasin extends Model
{
    use HasFactory;

    protected $table = 'magasins';

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_magasin', 'magasin_id', 'user_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function managers(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager');
    }

    // public function articles(): BelongsToMany
    // {
    //     return $this->belongsToMany(Article::class, 'operations', 'article_id', 'magasin_id');
    // }
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'stocks', 'article_id', 'magasin_id');
    }


    // Relation avec les stocks
    public function stocks()
    {
        return $this->hasMany(Stock::class);
    }

    public function ventes(): HasMany
    {
        return $this->hasMany(Vente::class);
    }

    public function approvisionnements(): HasMany
    {
        return $this->hasMany(Approvisionnement::class);
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    public function transfertsSortants(): HasMany
    {
        return $this->hasMany(TransfertStock::class, 'magasin_source_id');
    }

    public function transfertsEntrants(): HasMany
    {
        return $this->hasMany(TransfertStock::class, 'magasin_destination_id');
    }

    /**
     * Compteurs d'activité à charger avec withCount() pour la liste (évite une requête par ligne).
     */
    public const ACTIVITY_COUNTS = ['stocks', 'ventes', 'approvisionnements', 'mouvements', 'transfertsSortants', 'transfertsEntrants'];

    /**
     * Raison pour laquelle le magasin ne peut pas être supprimé (null = suppression possible).
     * Les ventes, approvisionnements et mouvements de stock sont supprimés en cascade avec le magasin :
     * un magasin qui a une activité doit donc être conservé pour garder l'historique intact.
     */
    public function deleteBlocker(): ?string
    {
        $n = fn (string $relation, string $attr) => $this->{$attr} ?? $this->{$relation}()->count();

        $stocks  = $n('stocks', 'stocks_count');
        $ventes  = $n('ventes', 'ventes_count');
        $appros  = $n('approvisionnements', 'approvisionnements_count');
        $transf  = $n('transfertsSortants', 'transferts_sortants_count') + $n('transfertsEntrants', 'transferts_entrants_count');
        $mouvts  = $n('mouvements', 'mouvements_count');

        $parts = [];
        if ($stocks > 0) $parts[] = $stocks . ' article' . ($stocks > 1 ? 's' : '') . ' en stock';
        if ($ventes > 0) $parts[] = $ventes . ' vente' . ($ventes > 1 ? 's' : '');
        if ($appros > 0) $parts[] = $appros . ' approvisionnement' . ($appros > 1 ? 's' : '');
        if ($transf > 0) $parts[] = $transf . ' transfert' . ($transf > 1 ? 's' : '');
        if (!$parts && $mouvts > 0) $parts[] = $mouvts . ' mouvement' . ($mouvts > 1 ? 's' : '') . ' de stock';

        return $parts ? 'Ce magasin a déjà une activité : ' . implode(', ', $parts) . '.' : null;
    }
}
