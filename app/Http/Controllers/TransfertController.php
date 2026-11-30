<?php

namespace App\Http\Controllers;

use App\Models\TransfertStock;
use App\Models\Magasin;
use App\Models\Stock;
use App\Services\TransfertService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class TransfertController extends Controller
{
    public function __construct(protected TransfertService $transfertService) {}

    public function index(Request $request)
    {
        return view('transferts.index');
    }

    public function ajaxIndex(Request $request)
    {
        $user       = auth()->user();
        $magasinIds = $user->getMagasinsIds();

        $transferts = TransfertStock::with(['lignes.article', 'magasinSource', 'magasinDestination', 'user'])
            ->where(function ($q) use ($magasinIds) {
                $q->whereIn('magasin_source_id', $magasinIds)
                  ->orWhereIn('magasin_destination_id', $magasinIds);
            })
            ->when($request->statut, fn($q) => $q->where('statut', $request->statut))
            ->latest()
            ->paginate($request->per_page ?: 15);

        return response()->json([
            'data' => $transferts->getCollection()->map(fn($t) => [
                'id'            => $t->id,
                'numero'        => $t->numero,
                // résumé des articles : le premier, puis « + N autres » ; la liste complète sert d'infobulle
                'article'       => $t->lignes->first()?->article?->entitled ?? '—',
                'nb_articles'   => $t->lignes->count(),
                'articles'      => $t->lignes->map(fn($l) => ($l->article?->entitled ?? '—') . ' × ' . $l->quantite)->implode(', '),
                'source'        => $t->magasinSource->entitled,
                'destination'   => $t->magasinDestination->entitled,
                'quantite'      => $t->lignes->sum('quantite'),
                'statut'        => $t->statut,
                'user'          => $t->user->name ?? '—',
                'date'          => $t->created_at->format('d/m/Y'),
            ]),
            'meta' => [
                'current_page' => $transferts->currentPage(),
                'last_page'    => $transferts->lastPage(),
                'per_page'     => $transferts->perPage(),
                'total'        => $transferts->total(),
            ],
        ]);
    }

    public function create()
    {
        $user = auth()->user();

        // Source : les magasins de l'utilisateur. Destination : tous les magasins (on peut envoyer vers un magasin qu'on ne gère pas).
        $magasinsSource = $user->isSuperAdmin()
            ? Magasin::orderBy('entitled')->get()
            : $user->magasins()->orderBy('entitled')->get();
        $magasinsDestination = Magasin::orderBy('entitled')->get();

        return view('transferts.create', compact('magasinsSource', 'magasinsDestination'));
    }

    public function store(Request $request)
    {
        // Identifiants en entiers : « 01 » et « 1 » désignent le même magasin (la règle « different » compare des chaînes)
        $request->merge([
            'magasin_source_id'      => (int) $request->input('magasin_source_id'),
            'magasin_destination_id' => (int) $request->input('magasin_destination_id'),
        ]);

        $request->validate([
            'magasin_source_id'      => 'required|exists:magasins,id',
            'magasin_destination_id' => 'required|exists:magasins,id|different:magasin_source_id',
            'lignes'                 => 'required|array|min:1',
            'lignes.*.article_id'    => 'required|integer|exists:articles,id|distinct',
            'lignes.*.quantite'      => 'required|integer|min:1',
            'notes'                  => 'nullable|string|max:500',
        ], [
            'magasin_destination_id.different' => 'Le magasin source et le magasin destination doivent être différents.',
            'lignes.required'                  => 'Ajoutez au moins un article à transférer.',
            'lignes.min'                       => 'Ajoutez au moins un article à transférer.',
            'lignes.*.article_id.distinct'     => 'Un article ne peut apparaître qu\'une seule fois dans le transfert.',
            'lignes.*.quantite.min'            => 'Chaque quantité doit être d\'au moins 1.',
        ]);

        $user = auth()->user();

        if (!$user->isSuperAdmin() && !$user->canAccessMagasin($request->magasin_source_id)) {
            abort(403, 'Vous n\'avez pas accès au magasin source.');
        }

        try {
            $transfert = $this->transfertService->initier($request->all(), $user->id);
            return redirect()
                ->route('transferts.show', $transfert->id)
                ->with('success', "Transfert {$transfert->numero} initié avec succès.");
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors())->withInput();
        }
    }

    public function show(int $id)
    {
        $transfert = TransfertStock::with([
            'lignes.article', 'magasinSource', 'magasinDestination',
            'user', 'confirmedBy',
        ])->findOrFail($id);

        // Visible uniquement par les utilisateurs qui ont accès au magasin source ou destination
        $user = auth()->user();
        abort_unless(
            $user->canAccessMagasin($transfert->magasin_source_id) || $user->canAccessMagasin($transfert->magasin_destination_id),
            403,
            "Vous n'avez pas accès à ce transfert."
        );

        return view('transferts.show', compact('transfert'));
    }

    public function confirmer(int $id)
    {
        $transfert = TransfertStock::with('lignes')->findOrFail($id);

        $user = auth()->user();
        if (!$user->isSuperAdmin() && !$user->canAccessMagasin($transfert->magasin_destination_id)) {
            abort(403, 'Vous n\'avez pas accès au magasin destination.');
        }

        try {
            $this->transfertService->confirmer($transfert, $user->id);
            return back()->with('success', 'Transfert confirmé. Stock destination mis à jour.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }

    public function annuler(int $id)
    {
        $transfert = TransfertStock::with('lignes')->findOrFail($id);

        $user = auth()->user();
        if (!$user->isSuperAdmin() && !$user->canAccessMagasin($transfert->magasin_source_id)) {
            abort(403, 'Vous n\'avez pas accès au magasin source.');
        }

        try {
            $this->transfertService->annuler($transfert, $user->id);
            return back()->with('success', 'Transfert annulé. Stock restitué.');
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }
    }
}
