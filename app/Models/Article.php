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
        'categorie_id', 'sous_categorie_id', 'code', 'couleur', 'description', 'entitled',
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

    public function sousCategorie(): BelongsTo
    {
        return $this->belongsTo(SousCategorie::class, 'sous_categorie_id');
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
}
