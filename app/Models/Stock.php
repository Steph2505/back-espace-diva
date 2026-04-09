<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Stock extends Model
{
    use HasFactory;
    protected $table = 'stocks';

    protected $fillable = ['magasin_id', 'article_id', 'qty_stock', 'updated_at'];
    
    // public function users(): BelongsTo
    // {
    //     return $this->belongsTo(User::class,'user_id');
    // }

    
    public function magasins():BelongsTo
    {
        return $this->belongsTo(Magasin::class,'magasin_id');
    }

    public function articles(): BelongsTo
    {
        return $this->BelongsTo(Article::class, 'article_id');
    }
}
