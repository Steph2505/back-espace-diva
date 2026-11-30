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

    /**
     * Raison pour laquelle le fournisseur ne peut pas être supprimé (null = suppression possible).
     * Un fournisseur lié à des approvisionnements est conservé : sa suppression effacerait
     * le fournisseur de l'historique de ces approvisionnements.
     */
    public function deleteBlocker(): ?string
    {
        $n = $this->approvisionnements_count ?? $this->approvisionnements()->count();

        return $n > 0
            ? 'Ce fournisseur est lié à ' . $n . ' approvisionnement' . ($n > 1 ? 's' : '') . '.'
            : null;
    }
}
