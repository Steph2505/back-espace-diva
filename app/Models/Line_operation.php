<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Article;
use App\Models\Operation;

class Line_operation extends Model
{
    use HasFactory;

    protected $table = 'lines_operation';

    protected $fillable = ['operation_id', 'article_id', 'qty', 'user_id', 'updated_at'];
    
    public function users(): BelongsTo
    {
        return $this->belongsTo(User::class,'user_id');
    }

    
    public function operations():BelongsTo
    {
        return $this->belongsTo(Operation::class,'operation_id');
    }

    public function articles(): BelongsTo
    {
        return $this->belongsTo(Article::class,'article_id');
    }
}
