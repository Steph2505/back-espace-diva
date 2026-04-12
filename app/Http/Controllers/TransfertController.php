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

        $transferts = TransfertStock::with(['article', 'magasinSource', 'magasinDestination', 'user'])
            ->where(function ($q) use ($magasinIds) {
                $q->whereIn('magasin_source_id', $magasinIds)
                  ->orWhereIn('magasin_destination_id', $magasinIds);
            })
            ->when($request->statut, fn($q) => $q->where('statut', $request->statut))
            ->latest()
            ->paginate($request->per_page ?: 15);

        return response()->json([
            'data' => $transferts->getCollection()->map(fn($t) => [
                'id'          => $t->id,
                'numero'      => $t->numero,
                'article'     => $t->article->entitled,
                'code'        => $t->article->code,
                'unite'       => $t->article->unite,
                'source'      => $t->magasinSource->entitled,
                'destination' => $t->magasinDestination->entitled,
                'quantite'    => $t->quantite,
                'statut'      => $t->statut,
                'user'        => $t->user->name ?? '—',
                'date'        => $t->created_at->format('d/m/Y'),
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
        $user     = auth()->user();
        $magasins = $user->isSuperAdmin()
            ? Magasin::orderBy('entitled')->get()
            : $user->magasins()->orderBy('entitled')->get();

        return view('transferts.create', compact('magasins'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'article_id'             => 'required|exists:articles,id',
            'magasin_source_id'      => 'required|exists:magasins,id',
            'magasin_destination_id' => 'required|exists:magasins,id|different:magasin_source_id',
            'quantite'               => 'required|integer|min:1',
            'notes'                  => 'nullable|string|max:500',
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
            'article', 'magasinSource', 'magasinDestination',
            'user', 'confirmedBy',
        ])->findOrFail($id);

        return view('transferts.show', compact('transfert'));
    }

    public function confirmer(int $id)
    {
        $transfert = TransfertStock::findOrFail($id);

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
        $transfert = TransfertStock::findOrFail($id);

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
