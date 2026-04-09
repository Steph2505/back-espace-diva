<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\Article;
use App\Models\Line_operation;
use App\Models\Magasin;

class Operation extends Model
{
    use HasFactory;

    protected $table = 'operations';

    public function articles():BelongsTo
    {
        return $this->BelongsTo(Article::class, 'stock');
    }
    public function magasins():BelongsTo
    {
        return $this->BelongsTo(Magasin::class,'magasin_id');
    }

    public function ligneArticle():HasMany
    {
        return $this->HasMany(Line_operation::class);
    }
    public function users():BelongsTo
    {
        return $this->BelongsTo(User::class,'user_id');
    }
}
