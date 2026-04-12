<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Stock extends Model
{
    use HasFactory;
    protected $table = 'stocks';

    protected $fillable = ['magasin_id', 'article_id', 'qty_stock', 'qty_min', 'qty_max'];
    
    // public function users(): BelongsTo
    // {
    //     return $this->belongsTo(User::class,'user_id');
    // }

    
    public function magasin(): BelongsTo
    {
        return $this->belongsTo(Magasin::class, 'magasin_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }

    // Aliases for backward compatibility
    public function magasins(): BelongsTo
    {
        return $this->magasin();
    }

    public function articles(): BelongsTo
    {
        return $this->article();
    }
}
