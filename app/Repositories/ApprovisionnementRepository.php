<?php

namespace App\Repositories;

use App\Models\Approvisionnement;

class ApprovisionnementRepository extends ResourceRepository
{
    public function __construct()
    {
        $this->model = new Approvisionnement();
    }

    public function pagination(string $search = null, string $statut = null, int $perPage = 15, ?\App\Models\User $user = null)
    {
        return Approvisionnement::with(['fournisseur', 'magasin', 'user'])
            // un utilisateur non super admin ne voit que les approvisionnements de ses magasins
            ->when($user && !$user->isSuperAdmin(), fn($q) => $q->whereIn('magasin_id', $user->getMagasinsIds()))
            ->when($search, fn($q) => $q->where(function ($q) use ($search) {
                $q->where('numero', 'like', "%$search%")
                  ->orWhereHas('fournisseur', fn($f) => $f->where('nom', 'like', "%$search%")->orWhere('entreprise', 'like', "%$search%"))
                  ->orWhereHas('magasin', fn($m) => $m->where('entitled', 'like', "%$search%"));
            }))
            ->when($statut, fn($q) => $q->where('statut', $statut))
            ->latest()
            ->paginate($perPage);
    }

    public function getById($id)
    {
        return Approvisionnement::with(['lignes.article', 'fournisseur', 'magasin', 'user'])
            ->findOrFail($id);
    }
}
