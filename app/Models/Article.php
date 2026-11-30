<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Magasin;

class Article extends Model
{
    use HasFactory;

    protected $table = 'articles';

    protected $fillable = [
        'categorie_id', 'code', 'couleur', 'description', 'entitled',
        'type_stock', 'user_id', 'prix_achat', 'prix_vente_detail',
        'prix_vente_gros', 'code_barre', 'image', 'unite', 'qte_alert',
        'commission_percent',
    ];
    
    public function users(): BelongsTo
    {
        return $this->belongsTo(User::class,'user_id');
    }

    
    public function categories(): BelongsTo
    {
        return $this->belongsTo(Categorie::class, 'categorie_id');
    }

    // public function magasins(): BelongsToMany
    // {
    //     return $this->belongsToMany(Magasin::class, 'operations', 'article_id', 'magasin_id');
    // }

    public function magasins(): BelongsToMany
    {
        return $this->belongsToMany(Magasin::class, 'stocks', 'article_id', 'magasin_id');
    }

    public function ligneArticle(): HasMany
    {
        return $this->HasMany(Line_operation::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    public function lignesVente(): HasMany
    {
        return $this->hasMany(LigneVente::class);
    }

    public function lignesApprovisionnement(): HasMany
    {
        return $this->hasMany(LigneApprovisionnement::class);
    }

    public function mouvements(): HasMany
    {
        return $this->hasMany(MouvementStock::class);
    }

    /**
     * Raison pour laquelle l'article ne peut pas être supprimé (null = suppression possible).
     * Un article déjà en stock ou déjà vendu doit être conservé pour garder l'historique intact.
     * Utilise les compteurs withCount('stocks', 'lignesVente') s'ils sont chargés, sinon interroge la base.
     */
    public function deleteBlocker(): ?string
    {
        $stocks = $this->stocks_count ?? $this->stocks()->count();
        $ventes = $this->lignes_vente_count ?? $this->lignesVente()->count();

        $raisons = [];
        if ($stocks > 0) {
            $raisons[] = "est déjà en stock ({$stocks} magasin" . ($stocks > 1 ? 's' : '') . ')';
        }
        if ($ventes > 0) {
            $raisons[] = "a déjà été vendu ({$ventes} ligne" . ($ventes > 1 ? 's' : '') . ' de vente)';
        }

        return $raisons ? 'Cet article ' . implode(' et ', $raisons) . '.' : null;
    }
}
