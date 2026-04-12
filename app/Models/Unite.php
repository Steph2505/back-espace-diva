<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Unite extends Model
{
    protected $table = 'unites';

    protected $fillable = ['nom'];

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'unite', 'nom');
    }
}
