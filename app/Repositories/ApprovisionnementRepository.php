<?php

namespace App\Repositories;

use App\Models\Approvisionnement;

class ApprovisionnementRepository extends ResourceRepository
{
    public function __construct()
    {
        $this->model = new Approvisionnement();
    }

    public function pagination(string $search = null, string $statut = null, int $perPage = 15)
    {
        return Approvisionnement::with(['fournisseur', 'magasin', 'user'])
            ->when($search, fn($q) => $q->where('numero', 'like', "%$search%"))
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
