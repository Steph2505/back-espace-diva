<?php

namespace App\Http\Controllers;

use App\Repositories\VenteRepository;
use App\Repositories\ArticleRepository;
use App\Services\StockService;
use App\Models\Article;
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

        // Magasin choisi dans le sélecteur : il doit être accessible à l'utilisateur
        if ($request->magasin_id) {
            abort_unless($user->canAccessMagasin((int) $request->magasin_id), 403, "Vous n'avez pas accès à ce magasin.");
        }
        $filterMagasinId = $request->magasin_id
            ? (int) $request->magasin_id
            : ($user->isSuperAdmin() ? null : $magasinId);

        $statsJour   = $this->venteRepository->statsJour($filterMagasinId, $magasinIds->toArray());
        $statsMois   = $this->venteRepository->statsMois($filterMagasinId, $magasinIds->toArray());
        $ventesGraph = $this->venteRepository->ventesParJour(7, $filterMagasinId, $magasinIds->toArray());

        // Alertes : le magasin choisi, sinon tous les magasins accessibles
        $alertes = $this->stockService->getAlertesPourMagasins(
            $filterMagasinId ? [$filterMagasinId] : $magasinIds->toArray()
        );

        // Clients visibles : ceux sans magasin (communs à tous) et ceux des magasins accessibles
        $nbClients = $user->isSuperAdmin()
            ? Client::count()
            : Client::where(fn($q) => $q->whereNull('magasin_id')->orWhereIn('magasin_id', $magasinIds))->count();

        $nbArticles = Article::count();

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

        if ($filterMagasinId) {
            abort_unless($user->canAccessMagasin($filterMagasinId), 403, "Vous n'avez pas accès à ce magasin.");
        }

        return response()->json([
            'stats_jour'   => $this->venteRepository->statsJour($filterMagasinId, $magasinIds),
            'stats_mois'   => $this->venteRepository->statsMois($filterMagasinId, $magasinIds),
            'ventes_graph' => $this->venteRepository->ventesParJour(7, $filterMagasinId, $magasinIds),
        ]);
    }
}
