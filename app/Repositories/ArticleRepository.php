<?php
 
namespace App\Repositories;
use Illuminate\Http\Request;
use App\Repositories\ResourceRepository;
use App\Models\Article;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class ArticleRepository extends ResourceRepository
{

     public function __construct(Article $article) {
        $this->model = $article;
    }

    public function getAll()
    {
        $articles = $this->model->with('categories')->get();

        if($articles){
            foreach ($articles as $article) {
                $article->label = $article->entitled.' - '.$article->couleur;
                $article->value = $article->id;
            }
        }

        return $articles;
    }

    public function getById($id)
    {
        $article = $this->model->with('categories')->find($id);
        if($article){
                $article->label = $article->entitled.' - '.$article->couleur;
                $article->value = $article->id;
        }
        return $article;
    }

    public function created($data = array())
    {
        $article = new Article();

        $article->entitled = $data['entitled'] ?? null;
        $article->description = $data['description'] ?? null;
        $article->couleur = $data['couleur'] ?? null;
        $article->code = $data['code'] ?? null;
        $article->type_stock = $data['type_stock'] ?? null;
        $article->categorie_id = $data['categorie_id'] ?? null;
        $article->prix_achat = $data['prix_achat'] ?? 0;
        $article->prix_vente_detail = $data['prix_vente_detail'] ?? 0;
        $article->prix_vente_gros = $data['prix_vente_gros'] ?? 0;
        $article->code_barre = $data['code_barre'] ?? null;
        $article->unite = $data['unite'] ?? 'pièce';
        $article->qte_alert = $data['qte_alert'] ?? null;
        $article->commission_percent = $data['commission_percent'] ?? 0;
        if (isset($data['image'])) {
            $article->image = $data['image'];
        }
        $article->user_id = Auth::user()->id;

        return $article->save();
    }


    //updated Article
    public function updated($id, $data = array())
    {
        $article = $this->model->where('id', $id)->first();

        $article->entitled = $data['entitled'] ?? $article->entitled;
        $article->description = $data['description'] ?? $article->description;
        $article->couleur = $data['couleur'] ?? $article->couleur;
        $article->code = $data['code'] ?? $article->code;
        $article->type_stock = $data['type_stock'] ?? $article->type_stock;
        if (isset($data['categorie_id'])) {
            $article->categorie_id = $data['categorie_id'];
        }
        $article->prix_achat = $data['prix_achat'] ?? $article->prix_achat;
        $article->prix_vente_detail = $data['prix_vente_detail'] ?? $article->prix_vente_detail;
        $article->prix_vente_gros = $data['prix_vente_gros'] ?? $article->prix_vente_gros;
        $article->code_barre = $data['code_barre'] ?? $article->code_barre;
        $article->unite = $data['unite'] ?? $article->unite;
        $article->qte_alert = $data['qte_alert'] ?? $article->qte_alert;
        $seuilModifie = isset($data['qte_alert']) && is_numeric($data['qte_alert']);
        $article->commission_percent = $data['commission_percent'] ?? $article->commission_percent;
        if (isset($data['image'])) {
            $article->image = $data['image'];
        }
        $article->user_id = Auth::user()->id;

        $resultat = $article->save();

        // Le seuil d'alerte de l'article est celui de toutes ses lignes de stock
        if ($seuilModifie) {
            \App\Models\Stock::where('article_id', $article->id)->update(['qty_min' => (int) $data['qte_alert']]);
        }

        return $resultat;
    }

    //Listing categ with pagination
    public function pagination($search, $perPage){

        $article = $this->model->with(['categories'])->withCount(['stocks', 'lignesVente']);

            if ($search) {
                $search = trim($search);
                $article->where(function ($q) use ($search) {
                    $q->where('entitled', 'LIKE', "%{$search}%")
                    ->orWhere('code', 'LIKE', "%{$search}%");
                });
            }

            $paginator = $article->paginate($perPage);

        return $paginator;
    }

    public function search(string $term, int $magasinId = null)
    {
        return $this->model
            ->with(['stocks' => fn($q) => $magasinId ? $q->where('magasin_id', $magasinId) : $q])
            ->whereHas('stocks', function ($q) use ($magasinId) {
                $q->where('qty_stock', '>', 0)
                  ->when($magasinId, fn($q) => $q->where('magasin_id', $magasinId));
            })
            ->where(function ($q) use ($term) {
                $q->where('entitled', 'like', "%$term%")
                  ->orWhere('code', 'like', "%$term%");
            })
            ->limit(15)
            ->get()
            ->map(function ($art) use ($magasinId) {
                $stock = $magasinId
                    ? $art->stocks->firstWhere('magasin_id', $magasinId)
                    : $art->stocks->first();
                $art->qty_stock = $stock?->qty_stock ?? 0;
                return $art;
            });
    }

}
