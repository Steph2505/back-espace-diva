<?php

namespace App\Http\Controllers;

use App\Models\Magasin;
use App\Repositories\ApprovisionnementRepository;
use App\Repositories\FournisseurRepository;
use App\Repositories\ArticleRepository;
use App\Services\ApprovisionnementService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ApprovisionnementController extends Controller
{
    public function __construct(
        protected ApprovisionnementRepository $approRepository,
        protected FournisseurRepository $fournisseurRepository,
        protected ArticleRepository $articleRepository,
        protected ApprovisionnementService $approService
    ) {}

    public function index(Request $request)
    {
        return view('approvisionnements.index');
    }

    public function ajaxIndex(Request $request)
    {
        $appros = $this->approRepository->pagination(
            $request->search,
            $request->statut,
            $request->per_page ?: 15,
            auth()->user()
        );

        return response()->json([
            'data' => $appros->getCollection()->map(fn($a) => [
                'id'            => $a->id,
                'numero'        => $a->numero,
                'date_commande' => $a->date_commande->format('d/m/Y'),
                'fournisseur'   => $a->fournisseur?->nom ?? '—',
                'magasin'       => $a->magasin->entitled,
                'montant_total' => (float) $a->montant_total,
                'statut'        => $a->statut,
            ]),
            'meta' => [
                'current_page' => $appros->currentPage(),
                'last_page'    => $appros->lastPage(),
                'per_page'     => $appros->perPage(),
                'total'        => $appros->total(),
            ],
        ]);
    }

    public function create()
    {
        // Un utilisateur non super admin ne voit que les magasins auxquels il a accès
        $user         = auth()->user();
        $magasins     = Magasin::orderBy('entitled')
            ->when(!$user->isSuperAdmin(), fn ($q) => $q->whereIn('id', $user->getMagasinsIds()))
            ->get();
        $fournisseurs = $this->fournisseurRepository->getAll();
        $articles     = $this->articleRepository->getAll();

        return view('approvisionnements.create', compact('magasins', 'fournisseurs', 'articles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'magasin_id'              => 'required|exists:magasins,id',
            'lignes'                  => 'required|array|min:1',
            'lignes.*.article_id'     => 'required|exists:articles,id',
            'lignes.*.quantite'       => 'required|integer|min:1',
            'lignes.*.prix_achat'     => 'required|numeric|min:1',
        ]);

        $appro = $this->approService->creer($request->all(), auth()->id());

        return redirect()->route('approvisionnements.show', $appro->id)
            ->with('success', "Approvisionnement {$appro->numero} créé avec succès.");
    }

    public function show(int $id)
    {
        $appro = $this->approRepository->getById($id);
        abort_unless($appro, 404);
        abort_unless(auth()->user()->canAccessMagasin($appro->magasin_id), 403, "Vous n'avez pas accès à ce magasin.");

        return view('approvisionnements.show', compact('appro'));
    }

    public function recevoir(int $id)
    {
        $appro = $this->approRepository->getById($id);
        abort_unless($appro, 404);
        abort_unless(auth()->user()->canAccessMagasin($appro->magasin_id), 403, "Vous n'avez pas accès à ce magasin.");

        try {
            $this->approService->recevoir($appro, auth()->id());
            return back()->with('success', "Approvisionnement {$appro->numero} réceptionné. Stock mis à jour.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }
}
