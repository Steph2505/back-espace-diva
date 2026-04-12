<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneApprovisionnement extends Model
{
    use HasFactory;

    protected $table = 'lignes_approvisionnement';

    protected $fillable = [
        'approvisionnement_id', 'article_id',
        'quantite', 'prix_achat', 'total_ligne',
    ];

    protected $casts = [
        'prix_achat'  => 'decimal:2',
        'total_ligne' => 'decimal:2',
    ];

    public function approvisionnement(): BelongsTo
    {
        return $this->belongsTo(Approvisionnement::class);
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
