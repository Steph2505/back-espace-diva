<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\MouvementStock;
use App\Models\Magasin;
use App\Services\StockService;
use App\Repositories\ArticleRepository;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function __construct(
        protected StockService $stockService,
        protected ArticleRepository $articleRepository
    ) {}

    public function index(Request $request)
    {
        $user      = auth()->user();
        $magasins  = $user->isSuperAdmin()
            ? Magasin::orderBy('entitled')->get()
            : $user->magasins()->orderBy('entitled')->get();

        $magasinId = $request->get('magasin_id', $magasins->first()?->id);
        $alertes   = $magasinId ? $this->stockService->getAlertes($magasinId) : collect();

        return view('stock.index', compact('magasins', 'magasinId', 'alertes'));
    }

    public function mouvements(Request $request)
    {
        $user     = auth()->user();
        $magasins = $user->isSuperAdmin()
            ? Magasin::orderBy('entitled')->get()
            : $user->magasins()->orderBy('entitled')->get();

        return view('stock.mouvements', compact('magasins'));
    }

    public function print(Request $request)
    {
        $user      = auth()->user();
        $magasins  = $user->isSuperAdmin()
            ? Magasin::orderBy('entitled')->get()
            : $user->magasins()->orderBy('entitled')->get();

        $magasinId = $request->get('magasin_id', $magasins->first()?->id);

        $stocks = Stock::with(['article.categories', 'magasin'])
            ->where('magasin_id', $magasinId)
            ->when($request->search, fn($q) => $q->whereHas('article', fn($a) => $a->where('entitled', 'like', "%{$request->search}%")))
            ->when($request->categorie_id, fn($q) => $q->whereHas('article', fn($a) => $a->where('categorie_id', $request->categorie_id)))
            ->get();

        $magasin = Magasin::find($magasinId);

        return view('stock.print', compact('stocks', 'magasin', 'magasins', 'magasinId'));
    }

    public function ajustement(Request $request)
    {
        $request->validate([
            'article_id'  => 'required|exists:articles,id',
            'magasin_id'  => 'required|exists:magasins,id',
            'qty_nouveau' => 'required|integer|min:0',
            'notes'       => 'nullable|string|max:255',
        ]);

        $this->stockService->ajuster(
            $request->article_id,
            $request->magasin_id,
            $request->qty_nouveau,
            auth()->id(),
            $request->notes
        );

        return back()->with('success', 'Stock ajusté avec succès.');
    }

    public function alertes(Request $request)
    {
        $magasinId = $request->magasin_id ?? auth()->user()?->magasin_id;
        $alertes   = $this->stockService->getAlertes($magasinId);

        return response()->json($alertes);
    }

    public function ajaxIndex(Request $request)
    {
        $user       = auth()->user();
        $magasinIds = $user->isSuperAdmin() ? [] : $user->getMagasinsIds()->toArray();

        $query = Stock::with(['article.categories', 'magasin'])
            ->when(!empty($magasinIds), fn($q) => $q->whereIn('magasin_id', $magasinIds))
            ->when($request->magasin_id, fn($q) => $q->where('magasin_id', $request->magasin_id))
            ->when($request->search, fn($q) => $q->whereHas('article', fn($a) => $a->where('entitled', 'like', "%{$request->search}%")));

        $stocks = $query->paginate($request->per_page ?: 20);

        return response()->json([
            'data' => $stocks->getCollection()->map(fn($s) => [
                'id'          => $s->id,
                'article_id'  => $s->article_id,
                'magasin_id'  => $s->magasin_id,
                'article'     => $s->article->entitled,
                'code'        => $s->article->code,
                'categorie'   => $s->article->categories->name ?? '—',
                'unite'       => $s->article->unite,
                'magasin'     => $s->magasin->entitled,
                'qty_stock'   => $s->qty_stock,
                'qty_min'     => $s->qty_min,
                'statut'      => $s->qty_stock <= 0 ? 'rupture' : ($s->qty_stock <= $s->qty_min ? 'alerte' : 'ok'),
            ]),
            'meta' => [
                'current_page' => $stocks->currentPage(),
                'last_page'    => $stocks->lastPage(),
                'per_page'     => $stocks->perPage(),
                'total'        => $stocks->total(),
            ],
        ]);
    }

    public function ajaxMouvements(Request $request)
    {
        $user       = auth()->user();
        $magasinIds = $user->isSuperAdmin() ? [] : $user->getMagasinsIds()->toArray();

        $mouvements = MouvementStock::with(['article', 'magasin', 'user'])
            ->when(!empty($magasinIds), fn($q) => $q->whereIn('magasin_id', $magasinIds))
            ->when($request->magasin_id, fn($q) => $q->where('magasin_id', $request->magasin_id))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->search, fn($q) => $q->whereHas('article', fn($a) => $a->where('entitled', 'like', "%{$request->search}%")))
            ->latest()
            ->paginate($request->per_page ?: 20);

        return response()->json([
            'data' => $mouvements->getCollection()->map(fn($m) => [
                'id'             => $m->id,
                'date'           => $m->created_at->format('d/m/Y H:i'),
                'article'        => $m->article->entitled,
                'magasin'        => $m->magasin->entitled,
                'type'           => $m->type,
                'quantite'       => $m->quantite,
                'qty_avant'      => $m->qty_avant,
                'qty_apres'      => $m->qty_apres,
                'reference_type' => $m->reference_type,
                'reference_id'   => $m->reference_id,
                'user'           => $m->user->name ?? '—',
            ]),
            'meta' => [
                'current_page' => $mouvements->currentPage(),
                'last_page'    => $mouvements->lastPage(),
                'per_page'     => $mouvements->perPage(),
                'total'        => $mouvements->total(),
            ],
        ]);
    }

    public function ajaxStock(Request $request, int $magasin)
    {
        $stocks = Stock::with('article')
            ->where('magasin_id', $magasin)
            ->where('qty_stock', '>', 0)
            ->when($request->search, fn($q) => $q->whereHas('article', fn($a) => $a->where('entitled', 'like', "%{$request->search}%")))
            ->get(['id', 'article_id', 'qty_stock']);

        return response()->json($stocks);
    }
}
