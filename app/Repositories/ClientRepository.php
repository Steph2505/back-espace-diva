<?php

namespace App\Repositories;

use App\Models\Client;

class ClientRepository extends ResourceRepository
{
    public function __construct()
    {
        $this->model = new Client();
    }

    /**
     * Liste paginée, filtrée par magasins accessibles à l'utilisateur.
     */
    public function pagination(string $search = null, int $perPage = 15, array $magasinIds = [])
    {
        return Client::when($search, fn($q) => $q->where('nom', 'like', "%$search%")
                ->orWhere('prenom', 'like', "%$search%")
                ->orWhere('telephone', 'like', "%$search%"))
            ->when(!empty($magasinIds), fn($q) => $q->whereIn('magasin_id', $magasinIds))
            ->latest()
            ->paginate($perPage);
    }

    public function getAll(array $magasinIds = [])
    {
        return Client::when(!empty($magasinIds), fn($q) => $q->whereIn('magasin_id', $magasinIds))
            ->orderBy('nom')
            ->get();
    }

    public function search(string $term, array $magasinIds = [])
    {
        return Client::where(function ($q) use ($term) {
                $q->where('nom', 'like', "%$term%")
                  ->orWhere('prenom', 'like', "%$term%")
                  ->orWhere('telephone', 'like', "%$term%");
            })
            ->when(!empty($magasinIds), fn($q) => $q->whereIn('magasin_id', $magasinIds))
            ->limit(10)
            ->get(['id', 'nom', 'prenom', 'telephone', 'type_client']);
    }

    public function created(array $data)
    {
        return Client::create($data);
    }

    public function updated(int $id, array $data)
    {
        unset($data['_method'], $data['_token']);
        return Client::where('id', $id)->update($data);
    }
}
