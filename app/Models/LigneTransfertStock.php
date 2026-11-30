<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LigneTransfertStock extends Model
{
    protected $table = 'lignes_transfert_stock';

    protected $fillable = ['transfert_stock_id', 'article_id', 'quantite'];

    public function transfert(): BelongsTo
    {
        return $this->belongsTo(TransfertStock::class, 'transfert_stock_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
