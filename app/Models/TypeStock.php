<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TypeStock extends Model
{
    protected $table = 'type_stocks';

    protected $fillable = ['nom', 'description'];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'type_stock', 'nom');
    }
}
