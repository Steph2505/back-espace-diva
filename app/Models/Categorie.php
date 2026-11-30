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

    /**
     * Raison pour laquelle la catégorie ne peut pas être supprimée (null = suppression possible).
     * Une catégorie utilisée par des articles doit être conservée.
     */
    public function deleteBlocker(): ?string
    {
        $n = $this->articles_count ?? Article::where('categorie_id', $this->id)
            ->count();

        return $n > 0
            ? 'Cette catégorie est utilisée par ' . $n . ' article' . ($n > 1 ? 's' : '') . '.'
            : null;
    }
}
