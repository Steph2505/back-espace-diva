<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
}
