<?php

namespace App\Repositories;

use App\Models\Vente;

class VenteRepository extends ResourceRepository
{
    public function __construct()
    {
        $this->model = new Vente();
    }

    public function pagination(
        string $search = null,
        string $statut = null,
        int $magasinId = null,
        int $perPage = 15,
        ?array $magasinIds = null,
        string $numero = null,
        string $dateDebut = null,
        string $dateFin = null,
        int $clientId = null
    ) {
        return Vente::with(['client', 'user', 'magasin'])
            ->when($clientId, fn($q) => $q->where('client_id', $clientId))
            ->when($numero,   fn($q) => $q->where('numero', 'like', "%$numero%"))
            ->when($search, function($q) use ($search) {
                $q->where(function($query) use ($search) {
                    $query->where('numero', 'like', "%$search%")
                          ->orWhereHas('client', fn($c) => $c->where('nom', 'like', "%$search%")->orWhere('prenom', 'like', "%$search%"))
                          ->orWhereHas('magasin', fn($m) => $m->where('entitled', 'like', "%$search%"));
                });
            })
            ->when($statut,    fn($q) => $q->where('statut', $statut))
            ->when($dateDebut, fn($q) => $q->whereDate('date_vente', '>=', $dateDebut))
            ->when($dateFin,   fn($q) => $q->whereDate('date_vente', '<=', $dateFin))
            ->when($magasinId, fn($q) => $q->where('magasin_id', $magasinId))
            // null = aucune restriction (super admin) ; un tableau limite aux magasins accessibles, même vide (rien à voir)
            ->when($magasinIds !== null, fn($q) => $q->whereIn('magasin_id', $magasinIds))
            ->latest()
            ->paginate($perPage);
    }

    public function getById($id)
    {
        return Vente::with(['lignes.article', 'client', 'magasin', 'user', 'paiements.user'])
            ->findOrFail($id);
    }

    public function statsJour(int $magasinId = null, ?array $magasinIds = null): array
    {
        $query = Vente::where('statut', 'validée')
            ->whereDate('date_vente', today());

        if ($magasinId) {
            $query->where('magasin_id', $magasinId);
        } elseif ($magasinIds !== null) {
            // null = tous les magasins (super admin) ; un tableau limite aux magasins accessibles, même vide (aucune vente visible)
            $query->whereIn('magasin_id', $magasinIds);
        }

        return [
            'total'  => $query->sum('montant_total'),
            'nombre' => $query->count(),
        ];
    }

    public function statsMois(int $magasinId = null, ?array $magasinIds = null): array
    {
        $query = Vente::where('statut', 'validée')
            ->whereMonth('date_vente', now()->month)
            ->whereYear('date_vente', now()->year);

        if ($magasinId) {
            $query->where('magasin_id', $magasinId);
        } elseif ($magasinIds !== null) {
            // null = tous les magasins (super admin) ; un tableau limite aux magasins accessibles, même vide (aucune vente visible)
            $query->whereIn('magasin_id', $magasinIds);
        }

        return [
            'total'  => $query->sum('montant_total'),
            'nombre' => $query->count(),
        ];
    }

    /**
     * Ventes validées des N derniers jours (aujourd'hui compris), un point par jour :
     * les jours sans vente sont présents avec un total à 0.
     *
     * @return array<int, array{jour:string, total:float, nombre:int}>
     */
    public function ventesParJour(int $jours = 7, int $magasinId = null, ?array $magasinIds = null): array
    {
        $debut = today()->subDays($jours - 1);

        $lignes = Vente::selectRaw('DATE(date_vente) as jour, SUM(montant_total) as total, COUNT(*) as nombre')
            ->where('statut', 'validée')
            ->whereDate('date_vente', '>=', $debut)
            ->when($magasinId, fn($q) => $q->where('magasin_id', $magasinId))
            ->when(!$magasinId && $magasinIds !== null, fn($q) => $q->whereIn('magasin_id', $magasinIds))
            ->groupBy('jour')
            ->get()
            ->keyBy('jour');

        $serie = [];
        for ($i = 0; $i < $jours; $i++) {
            $jour    = $debut->copy()->addDays($i)->toDateString();
            $serie[] = [
                'jour'   => $jour,
                'total'  => (float) ($lignes[$jour]->total ?? 0),
                'nombre' => (int) ($lignes[$jour]->nombre ?? 0),
            ];
        }

        return $serie;
    }
}
