<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fournisseur extends Model
{
    use HasFactory;

    protected $table = 'fournisseurs';

    protected $fillable = [
        'nom', 'contact', 'telephone', 'email', 'adresse', 'entreprise',
    ];

    public function approvisionnements(): HasMany
    {
        return $this->hasMany(Approvisionnement::class);
    }
}
