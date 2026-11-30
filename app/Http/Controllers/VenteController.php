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
        $user       = auth()->user();
        $magasinIds = $user->isSuperAdmin() ? null : $user->getMagasinsIds()->map(fn($id) => (int) $id)->all();
        $magasinId  = $request->magasin_id ? (int) $request->magasin_id : null;

        if ($magasinId) {
            abort_unless($user->canAccessMagasin($magasinId), 403, "Vous n'avez pas accès à ce magasin.");
        }

        $request->validate([
            'date_debut' => 'nullable|date',
            'date_fin'   => 'nullable|date',
        ]);

        // Période : si les deux dates sont inversées, on les remet dans l'ordre
        $debut = $request->date_debut;
        $fin   = $request->date_fin;
        if ($debut && $fin && $debut > $fin) {
            [$debut, $fin] = [$fin, $debut];
        }

        $ventes = $this->venteRepository->pagination(
            $request->search,
            $request->statut,
            $magasinId,
            $request->per_page ?: 15,
            $magasinIds,
            $request->numero,
            $debut,
            $fin,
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
                        'date' => $vente->date_vente->format('d/m/Y'),   // formatée ici : pas de décalage de fuseau côté navigateur
                        'montant_total' => $vente->montant_total,
                        'statut' => $vente->statut,
                        'is_payee' => $vente->isPayee(),
                        'reste_a_payer' => $vente->getResteAPayer(),
                        // État du paiement : seulement pour une vente validée (un brouillon ou une vente annulée n'est pas « à payer »)
                        'paiement' => $vente->statut !== 'validée' ? null
                            : ($vente->isPayee() ? 'solde' : ((float) $vente->montant_paye > 0 ? 'partiel' : 'impaye')),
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

        // Sinon, retourner la vue normale (seulement les magasins accessibles)
        $magasins = Magasin::orderBy('entitled')
            ->when($magasinIds !== null, fn($q) => $q->whereIn('id', $magasinIds))
            ->get();
        return view('ventes.index', compact('ventes', 'magasins'));
    }

    public function create()
    {
        // Vente possible dans tous les magasins auxquels l'utilisateur a accès
        $user     = auth()->user();
        $magasins = Magasin::orderBy('entitled')
            ->when(!$user->isSuperAdmin(), fn($q) => $q->whereIn('id', $user->getMagasinsIds()->map(fn($id) => (int) $id)->all()))
            ->get();
        $clients  = $this->clientRepository->getAll($user->isSuperAdmin() ? null : $user->getMagasinsIds()->toArray());

        return view('ventes.create', compact('magasins', 'clients'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'magasin_id'             => 'required|exists:magasins,id',
            'client_id'              => 'nullable|exists:clients,id',
            'remise'                 => 'nullable|numeric|min:0|max:100',
            'notes'                  => 'nullable|string|max:500',
            'lignes'                 => 'required|array|min:1',
            'lignes.*.article_id'    => 'required|integer|exists:articles,id|distinct',
            'lignes.*.quantite'      => 'required|integer|min:1',
            'lignes.*.prix_unitaire' => 'required|numeric|min:1',
        ], [
            'lignes.required'                  => 'Ajoutez au moins un article à la vente.',
            'lignes.min'                       => 'Ajoutez au moins un article à la vente.',
            'lignes.*.article_id.distinct'     => "Un article ne peut apparaître qu'une seule fois dans la vente.",
            'lignes.*.quantite.min'            => 'Chaque quantité doit être d\'au moins 1.',
            'lignes.*.prix_unitaire.min'       => 'Le prix unitaire minimum est 1.',
            'remise.max'                       => 'La remise ne peut pas dépasser 100 %.',
        ]);

        abort_unless(auth()->user()->canAccessMagasin((int) $request->magasin_id), 403, "Vous n'avez pas accès à ce magasin.");

        // Un client rattaché à un magasin n'est utilisable que par ceux qui ont accès à ce magasin
        if ($request->client_id) {
            $client = \App\Models\Client::find($request->client_id);
            abort_unless(
                !$client->magasin_id || auth()->user()->canAccessMagasin($client->magasin_id),
                403,
                "Vous n'avez pas accès à ce client."
            );
        }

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

    /** Une vente n'est consultable / modifiable que par ceux qui ont accès à son magasin. */
    protected function autoriser($vente): void
    {
        abort_unless($vente, 404);
        abort_unless(auth()->user()->canAccessMagasin($vente->magasin_id), 403, "Vous n'avez pas accès à cette vente.");
    }

    public function show(int $id)
    {
        $vente = $this->venteRepository->getById($id);
        $this->autoriser($vente);
        return view('ventes.show', compact('vente'));
    }

    public function print(int $id)
    {
        $vente = $this->venteRepository->getById($id);
        $this->autoriser($vente);
        return view('ventes.print', compact('vente'));
    }

    public function valider(int $id)
    {
        $vente = $this->venteRepository->getById($id);
        $this->autoriser($vente);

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
        $this->autoriser($vente);

        $this->venteService->annuler($vente, auth()->id());
        return back()->with('success', "Vente {$vente->numero} annulée.");
    }
}
