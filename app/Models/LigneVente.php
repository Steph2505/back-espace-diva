<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneVente extends Model
{
    use HasFactory;

    protected $table = 'lignes_vente';

    protected $fillable = [
        'vente_id', 'article_id', 'quantite',
        'prix_unitaire', 'remise', 'total_ligne',
    ];

    protected $casts = [
        'prix_unitaire' => 'decimal:2',
        'remise'        => 'decimal:2',
        'total_ligne'   => 'decimal:2',
    ];

    public function vente(): BelongsTo
    {
        return $this->belongsTo(Vente::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
