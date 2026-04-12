<?php

namespace App\Http\Controllers;

use App\Models\Magasin;
use App\Repositories\VenteRepository;
use App\Repositories\ClientRepository;
use App\Repositories\ArticleRepository;
use App\Services\VenteService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class VenteController extends Controller
{
    public function __construct(
        protected VenteRepository $venteRepository,
        protected ClientRepository $clientRepository,
        protected ArticleRepository $articleRepository,
        protected VenteService $venteService
    ) {}

    public function index(Request $request)
    {
        $ventes = $this->venteRepository->pagination(
            $request->search,
            $request->statut,
            $request->magasin_id ?: auth()->user()?->magasin_id,
            $request->per_page ?: 15,
            [],
            $request->numero,
            $request->date_debut,
            $request->date_fin,
            $request->client_id ? (int) $request->client_id : null
        );

        // Si c'est une requête AJAX, retourner JSON
        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'data' => $ventes->map(function ($vente) {
                    return [
                        'id' => $vente->id,
                        'numero' => $vente->numero,
                        'date_vente' => $vente->date_vente,
                        'montant_total' => $vente->montant_total,
                        'statut' => $vente->statut,
                        'is_payee' => $vente->isPayee(),
                        'reste_a_payer' => $vente->getResteAPayer(),
                        'client' => $vente->client ? [
                            'nom' => $vente->client->nom,
                            'prenom' => $vente->client->prenom,
                        ] : null,
                        'magasin' => [
                            'id' => $vente->magasin->id,
                            'entitled' => $vente->magasin->entitled,
                        ],
                    ];
                }),
                'meta' => [
                    'current_page' => $ventes->currentPage(),
                    'last_page' => $ventes->lastPage(),
                    'per_page' => $ventes->perPage(),
                    'total' => $ventes->total(),
                ]
            ]);
        }

        // Sinon, retourner la vue normale
        $magasins = \App\Models\Magasin::orderBy('entitled')->get();
        return view('ventes.index', compact('ventes', 'magasins'));
    }

    public function create()
    {
        // Les ventes se font uniquement via la Boutique ED
        $boutique = Magasin::where('entitled', 'Boutique ED')->first();
        $magasins = $boutique ? collect([$boutique]) : Magasin::orderBy('entitled')->get();
        $clients  = $this->clientRepository->getAll();

        return view('ventes.create', compact('magasins', 'clients', 'boutique'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'magasin_id'           => 'required|exists:magasins,id',
            'lignes'               => 'required|array|min:1',
            'lignes.*.article_id'  => 'required|exists:articles,id',
            'lignes.*.quantite'    => 'required|integer|min:1',
            'lignes.*.prix_unitaire' => 'required|numeric|min:0',
        ]);

        try {
            $vente = $this->venteService->creer($request->all(), auth()->id());

            if ($request->expectsJson()) {
                return response()->json([
                    'success'  => true,
                    'redirect' => route('ventes.show', $vente->id),
                    'message'  => "Vente {$vente->numero} créée avec succès.",
                ]);
            }

            return redirect()->route('ventes.show', $vente->id)
                ->with('success', "Vente {$vente->numero} créée avec succès.");
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['errors' => $e->errors()], 422);
            }
            return back()->withErrors($e->errors())->withInput();
        }
    }

    public function show(int $id)
    {
        $vente = $this->venteRepository->getById($id);
        return view('ventes.show', compact('vente'));
    }

    public function print(int $id)
    {
        $vente = $this->venteRepository->getById($id);
        return view('ventes.print', compact('vente'));
    }

    public function valider(int $id)
    {
        $vente = $this->venteRepository->getById($id);

        try {
            $this->venteService->valider($vente, auth()->id());
            return back()->with('success', "Vente {$vente->numero} validée. Stock mis à jour.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    public function annuler(int $id)
    {
        $vente = $this->venteRepository->getById($id);

        $this->venteService->annuler($vente, auth()->id());
        return back()->with('success', "Vente {$vente->numero} annulée.");
    }
}
