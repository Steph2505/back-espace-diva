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

    /** Identifiants des magasins que l'utilisateur connecté peut consulter. */
    protected function magasinsAccessibles(): array
    {
        return auth()->user()->getMagasinsIds()->map(fn($id) => (int) $id)->all();
    }

    public function index(Request $request)
    {
        $user      = auth()->user();
        $magasins  = $user->isSuperAdmin()
            ? Magasin::orderBy('entitled')->get()
            : $user->magasins()->orderBy('entitled')->get();

        $magasinId = $request->get('magasin_id', '');
        if ($magasinId !== '' && $magasinId !== null) {
            abort_unless($user->canAccessMagasin((int) $magasinId), 403, "Vous n'avez pas accès à ce magasin.");
        } elseif (!$user->isSuperAdmin() && $magasins->count() === 1) {
            // Un utilisateur qui n'a qu'un magasin le voit présélectionné
            $magasinId = $magasins->first()->id;
        }

        // Bandeau d'alertes : le magasin choisi, sinon tous les magasins accessibles
        $alertes = $this->stockService->getAlertesPourMagasins(
            $magasinId ? [(int) $magasinId] : $this->magasinsAccessibles()
        );

        $categories = \App\Models\Categorie::orderBy('entitled')->get()
            ->map(fn($c) => ['id' => $c->id, 'entitled' => $c->entitled]);

        return view('stock.index', compact('magasins', 'magasinId', 'alertes', 'categories'));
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

        $magasinId = $request->get('magasin_id', '') ?: null;
        $search    = $request->get('search', '');
        $statut    = $request->get('statut', '');

        $stocks = Stock::with(['article.categories', 'magasin'])
            // seulement les magasins accessibles (l'impression « tous les magasins » ne doit pas tout révéler)
            ->when(!$user->isSuperAdmin(), fn($q) => $q->whereIn('magasin_id', $this->magasinsAccessibles()))
            ->when($magasinId, fn($q) => $q->where('magasin_id', $magasinId))
            ->when($request->categorie_id, fn($q) => $q->whereHas('article', fn($a) => $a->where('categorie_id', $request->categorie_id)))
            ->when($search, fn($q) => $q->whereHas('article', fn($a) => $a
                ->where('entitled', 'like', "%{$search}%")
                ->orWhereHas('categories', fn($c) => $c->where('entitled', 'like', "%{$search}%"))
            ))
            ->when($statut === 'rupture', fn($q) => $q->where('qty_stock', '<=', 0))
            ->when($statut === 'alerte',  fn($q) => $q->where('qty_stock', '>', 0)->whereColumn('qty_stock', '<=', 'qty_min'))
            ->when($statut === 'ok',      fn($q) => $q->whereColumn('qty_stock', '>', 'qty_min'))
            ->get()
            // lecture facile sur papier : par magasin, puis par article
            ->sortBy(fn($s) => [mb_strtolower($s->magasin->entitled ?? ''), mb_strtolower($s->article->entitled ?? '')])
            ->values();

        $magasin = $magasinId ? Magasin::find($magasinId) : null;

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

        abort_unless(auth()->user()->canAccessMagasin((int) $request->magasin_id), 403, "Vous n'avez pas accès à ce magasin.");

        $actuel = (int) Stock::where('article_id', $request->article_id)->where('magasin_id', $request->magasin_id)->value('qty_stock');
        if ((int) $request->qty_nouveau === $actuel) {
            return back()->withErrors(['qty_nouveau' => "La nouvelle quantité est identique à la quantité actuelle ({$actuel}) : rien à ajuster."]);
        }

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
        $user = auth()->user();

        if ($request->magasin_id) {
            abort_unless($user->canAccessMagasin((int) $request->magasin_id), 403, "Vous n'avez pas accès à ce magasin.");
            $ids = [(int) $request->magasin_id];
        } else {
            $ids = $this->magasinsAccessibles();
        }

        return response()->json($this->stockService->getAlertesPourMagasins($ids));
    }

    public function ajaxIndex(Request $request)
    {
        $user   = auth()->user();
        $search = $request->search;

        $query = Stock::with(['article.categories', 'magasin'])
            // un utilisateur sans magasin ne voit rien (et non pas tout)
            ->when(!$user->isSuperAdmin(), fn($q) => $q->whereIn('magasin_id', $this->magasinsAccessibles()))
            ->when($request->magasin_id, fn($q) => $q->where('magasin_id', $request->magasin_id))
            ->when($request->categorie_id, fn($q) => $q->whereHas('article', fn($a) => $a->where('categorie_id', $request->categorie_id)))
            ->when($search, fn($q) => $q->whereHas('article', fn($a) => $a
                ->where('entitled', 'like', "%{$search}%")
                ->orWhereHas('categories', fn($c) => $c->where('entitled', 'like', "%{$search}%"))
            ))
            ->when($request->statut === 'rupture', fn($q) => $q->where('qty_stock', '<=', 0))
            ->when($request->statut === 'alerte',  fn($q) => $q->where('qty_stock', '>', 0)->whereColumn('qty_stock', '<=', 'qty_min'))
            ->when($request->statut === 'ok',      fn($q) => $q->whereColumn('qty_stock', '>', 'qty_min'));

        $stocks = $query->paginate($request->per_page ?: 20);

        return response()->json([
            'data' => $stocks->getCollection()->map(fn($s) => [
                'id'             => $s->id,
                'article_id'     => $s->article_id,
                'magasin_id'     => $s->magasin_id,
                'article'        => $s->article->entitled,
                'code'           => $s->article->code,
                'categorie'      => $s->article->categories->entitled ?? '—',
                'unite'          => $s->article->unite,
                'magasin'        => $s->magasin->entitled,
                'qty_stock'      => $s->qty_stock,
                'qty_min'        => $s->qty_min,
                'statut'         => $s->qty_stock <= 0 ? 'rupture' : ($s->qty_stock <= $s->qty_min ? 'alerte' : 'ok'),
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
        $user = auth()->user();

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

        $mouvements = MouvementStock::with(['article', 'magasin', 'user'])
            // Un utilisateur non super admin ne voit que les mouvements de ses magasins
            // (même s'il n'en a aucun : il ne voit alors rien, et non pas tout)
            ->when(!$user->isSuperAdmin(), fn($q) => $q->whereIn('magasin_id', $user->getMagasinsIds()))
            ->when($request->magasin_id, fn($q) => $q->where('magasin_id', $request->magasin_id))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($debut, fn($q) => $q->whereDate('created_at', '>=', $debut))
            ->when($fin, fn($q) => $q->whereDate('created_at', '<=', $fin))
            ->when($request->search, fn($q) => $q->whereHas('article', fn($a) => $a
                ->where('entitled', 'like', "%{$request->search}%")
                ->orWhere('code', 'like', "%{$request->search}%")))
            ->latest()
            ->orderByDesc('id')          // ordre stable pour les mouvements du même instant
            ->paginate($request->per_page ?: 20);

        $references = $this->resoudreReferences($mouvements->getCollection());

        return response()->json([
            'data' => $mouvements->getCollection()->map(function ($m) use ($references) {
                $ref = $references[$m->reference_type . '#' . $m->reference_id] ?? null;

                return [
                    'id'              => $m->id,
                    'date'            => $m->created_at->format('d/m/Y H:i'),
                    'article'         => $m->article?->entitled ?? '—',
                    'magasin'         => $m->magasin?->entitled ?? '—',
                    'type'            => $m->type,
                    'quantite'        => $m->quantite,
                    // variation réelle (positive ou négative), quel que soit le type de mouvement
                    'variation'       => $m->qty_apres - $m->qty_avant,
                    'qty_avant'       => $m->qty_avant,
                    'qty_apres'       => $m->qty_apres,
                    'reference_label' => $ref['label'] ?? null,    // « Transfert »
                    'reference_numero'=> $ref['numero'] ?? null,   // « TRF-2026-00005 »
                    'reference_url'   => $ref['url'] ?? null,
                    'user'            => $m->user->name ?? '—',
                ];
            }),
            'meta' => [
                'current_page' => $mouvements->currentPage(),
                'last_page'    => $mouvements->lastPage(),
                'per_page'     => $mouvements->perPage(),
                'total'        => $mouvements->total(),
            ],
        ]);
    }

    /**
     * Transforme (reference_type, reference_id) en libellé + numéro lisible + lien.
     * Une seule requête par type de document pour toute la page.
     *
     * @return array<string, array{label:string, numero:?string, url:?string}> clé « type#id »
     */
    protected function resoudreReferences($mouvements): array
    {
        $types = [
            // type de référence => [libellé, modèle, préfixe d'URL]
            'vente'             => ['Vente',              \App\Models\Vente::class,             '/ventes/'],
            'approvisionnement' => ['Approvisionnement',  \App\Models\Approvisionnement::class, '/approvisionnements/'],
            'transfert'         => ['Transfert',          \App\Models\TransfertStock::class,    '/transferts/'],
            'retour_transfert'  => ['Retour de transfert', \App\Models\TransfertStock::class,   '/transferts/'],
        ];

        $resultat = [];
        foreach ($mouvements->groupBy('reference_type') as $type => $groupe) {
            if (!$type) continue;

            $ids = $groupe->pluck('reference_id')->filter()->unique()->all();

            if (!isset($types[$type])) {
                // type inconnu (ex. ajustement manuel) : libellé seul, sans lien
                foreach ($ids as $id) {
                    $resultat["$type#$id"] = ['label' => ucfirst(str_replace('_', ' ', $type)), 'numero' => null, 'url' => null];
                }
                continue;
            }

            [$label, $modele, $prefixe] = $types[$type];
            $numeros = $modele::whereIn('id', $ids)->pluck('numero', 'id');

            foreach ($ids as $id) {
                $resultat["$type#$id"] = [
                    'label'  => $label,
                    'numero' => $numeros[$id] ?? ('#' . $id),
                    'url'    => isset($numeros[$id]) ? $prefixe . $id : null,
                ];
            }
        }

        return $resultat;
    }

    public function ajaxStock(Request $request, int $magasin)
    {
        abort_unless(auth()->user()->canAccessMagasin($magasin), 403, "Vous n'avez pas accès à ce magasin.");

        $stocks = Stock::with('article')
            ->where('magasin_id', $magasin)
            ->where('qty_stock', '>', 0)
            ->when($request->search, fn($q) => $q->whereHas('article', fn($a) => $a->where('entitled', 'like', "%{$request->search}%")))
            ->get(['id', 'article_id', 'qty_stock']);

        return response()->json($stocks);
    }
}
