<?php

namespace App\Http\Controllers;

use App\Repositories\VenteRepository;
use App\Repositories\ArticleRepository;
use App\Services\StockService;
use App\Models\Client;
use App\Models\Magasin;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(
        protected VenteRepository  $venteRepository,
        protected ArticleRepository $articleRepository,
        protected StockService     $stockService
    ) {}

    public function index(Request $request)
    {
        $user       = auth()->user();
        $magasinIds = $user->getMagasinsIds();

        // Statistiques filtrées selon les magasins accessibles
        // Pour le super_admin, magasinId=null = toutes les données
        $magasinId = $user->isSuperAdmin() ? null : ($magasinIds->first() ?? null);

        // Si plusieurs magasins accessibles, prendre le premier sélectionné ou null (vue globale)
        $filterMagasinId = $request->magasin_id
            ? (int) $request->magasin_id
            : ($user->isSuperAdmin() ? null : $magasinId);

        $statsJour   = $this->venteRepository->statsJour($filterMagasinId, $magasinIds->toArray());
        $statsMois   = $this->venteRepository->statsMois($filterMagasinId, $magasinIds->toArray());
        $alertes     = $this->stockService->getAlertesPourMagasins($magasinIds->toArray());
        $ventesGraph = $this->venteRepository->ventesParJour(7, $filterMagasinId, $magasinIds->toArray());

        // Données globales — uniquement super_admin et admin
        $nbClients  = $user->isSuperAdmin()
            ? Client::count()
            : Client::whereIn('magasin_id', $magasinIds)->count();

        $nbArticles = $this->articleRepository->getAll()->count();

        // Magasins de l'utilisateur pour le sélecteur
        $mesmagasins = $user->isSuperAdmin()
            ? Magasin::orderBy('entitled')->get()
            : $user->magasins()->orderBy('entitled')->get();

        // Données admin uniquement
        $nbUtilisateurs = $user->hasAnyRole(['super_admin', 'admin'])
            ? User::where('status', true)->count()
            : null;

        return view('dashboard.index', compact(
            'statsJour', 'statsMois', 'alertes',
            'nbClients', 'nbArticles', 'ventesGraph',
            'mesmagasins', 'filterMagasinId', 'nbUtilisateurs'
        ));
    }

    public function ajaxStats(Request $request)
    {
        $user       = auth()->user();
        $magasinIds = $user->getMagasinsIds()->toArray();

        $filterMagasinId = $request->magasin_id
            ? (int) $request->magasin_id
            : null;

        return response()->json([
            'stats_jour'   => $this->venteRepository->statsJour($filterMagasinId, $magasinIds),
            'stats_mois'   => $this->venteRepository->statsMois($filterMagasinId, $magasinIds),
            'ventes_graph' => $this->venteRepository->ventesParJour(7, $filterMagasinId, $magasinIds),
        ]);
    }
}
