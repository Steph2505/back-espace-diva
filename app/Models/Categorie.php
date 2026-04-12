<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categorie extends Model
{
    use HasFactory;

    protected $table = 'categories';

    protected $fillable = ['entitled', 'code'];

    // Alias pour compatibilité : $cat->name retourne $cat->entitled
    public function getNameAttribute(): ?string
    {
        return $this->entitled;
    }

    public function article(): HasMany
    {
        return $this->hasMany(Article::class, 'categorie_id');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'categorie_id');
    }

    public function sousCategories(): HasMany
    {
        return $this->hasMany(SousCategorie::class, 'categorie_id');
    }
}
