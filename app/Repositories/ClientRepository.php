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
    /**
     * Restreint aux clients visibles : ceux sans magasin (communs à tous) et ceux des magasins accessibles.
     * $magasinIds = null : aucune restriction (super admin) ; tableau vide : seulement les clients communs.
     */
    protected function visiblesPour($query, ?array $magasinIds)
    {
        return $query->when($magasinIds !== null, fn($q) => $q->where(
            fn($w) => $w->whereNull('magasin_id')->orWhereIn('magasin_id', $magasinIds)
        ));
    }

    /**
     * Tous les clients (listes de sélection). $magasinIds = null : aucune restriction ;
     * sinon les clients communs (sans magasin) et ceux des magasins accessibles.
     */
    public function getAll(?array $magasinIds = null)
    {
        return $this->visiblesPour(Client::query(), $magasinIds)
            ->orderBy('nom')
            ->get();
    }

    public function pagination(string $search = null, int $perPage = 15, ?array $magasinIds = null)
    {
        $query = Client::withCount('ventes')
            // la recherche est groupée : sans cela, « OR » contournait le filtre de magasin
            ->when($search, fn($q) => $q->where(function ($q) use ($search) {
                $q->where('nom', 'like', "%$search%")
                  ->orWhere('prenom', 'like', "%$search%")
                  ->orWhere('telephone', 'like', "%$search%")
                  ->orWhere('email', 'like', "%$search%");
            }));

        return $this->visiblesPour($query, $magasinIds)->latest()->paginate($perPage);
    }

    public function search(string $term, ?array $magasinIds = null)
    {
        $query = Client::where(function ($q) use ($term) {
            $q->where('nom', 'like', "%$term%")
              ->orWhere('prenom', 'like', "%$term%")
              ->orWhere('telephone', 'like', "%$term%");
        });

        return $this->visiblesPour($query, $magasinIds)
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
