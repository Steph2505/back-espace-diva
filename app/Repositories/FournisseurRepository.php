<?php

namespace App\Repositories;

use App\Models\Fournisseur;

class FournisseurRepository extends ResourceRepository
{
    public function __construct()
    {
        $this->model = new Fournisseur();
    }

    public function pagination(string $search = null, int $perPage = 10)
    {
        return Fournisseur::withCount('approvisionnements')
            ->when($search, fn($q) => $q->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%$search%")
                  ->orWhere('entreprise', 'like', "%$search%")
                  ->orWhere('contact', 'like', "%$search%")
                  ->orWhere('telephone', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%");
            }))
            ->latest()
            ->paginate($perPage);
    }

    public function getAll()
    {
        return Fournisseur::orderBy('nom')->get();
    }

    public function created(array $data)
    {
        return Fournisseur::create($data);
    }

    public function updated(int $id, array $data)
    {
        unset($data['_method'], $data['_token']);
        return Fournisseur::where('id', $id)->update($data);
    }
}
