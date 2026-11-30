<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use App\Repositories\ArticleRepository;
use App\Repositories\CategorieRepository;
use App\Models\Unite;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;



class ArticleController extends Controller
{
    protected $articleRepository;
    protected $categorieRepository;

    public function __construct(articleRepository $articleRepository, categorieRepository $categorieRepository) {
        $this->articleRepository = $articleRepository;
        $this->categorieRepository = $categorieRepository;
    }
    //

    public function index(Request $request)
    {
        try {
            $perPage = (int) $request->input('per_page', 10);
            $search = $request->input('search');

            // Validation basique de per_page
            $perPage = $perPage > 0 ? min($perPage, 100) : 10; // Limite max à 100 pour sécurité

            if (is_null($perPage)) {
                $perPage = 10; // Valeur par défaut
            }
            
            $articles = $this->articleRepository->pagination($search,$perPage);

            return response()->json([
                'articles' => $articles->items(),
                'meta' => [
                    'current_page' => $articles->currentPage(),
                    'last_page' => $articles->lastPage(),
                    'per_page' => $articles->perPage(),
                    'total' => $articles->total(),
                    'ici' => $perPage,
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Erreur dans ArticleController@index', [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
                'search' => $request->input('search'),
                'per_page' => $request->input('per_page'),
            ]);

            return response()->json([
                'articles' => [],
                'meta' => [
                    'current_page' => 1,
                    'last_page' => 1,
                    'per_page' => (int) $request->input('per_page', 10),
                    'total' => 0,
                ],
                'error' => 'Impossible de charger les articles. Veuillez réessayer plus tard.'
            ], 500);
        }
    }

    public function getArticles(){

        $article = $this->articleRepository->getAll();

        if(isset($article)){

            return response()->json([
                    "success" => true,
                    "articles" => $article
                ]);
        }
        else{
            return response()->json([
                "success" => false,
                "articles" => "Erreur contacter votre administrateur..."
            ]);
        }
    }
    public function test(){

        $article = $this->articleRepository->getAll();

        if(isset($article)){

            return response()->json([
                    "success" => true,
                    "articles" => $article
                ]);
        }
        else{
            return response()->json([
                "success" => false,
                "articles" => "Erreur contacter votre administrateur..."
            ]);
        }
    }


    public function create(){
        try {
            $category = $this->categorieRepository->getAll();
            return response()->json([
                    "success" => true,
                    "categories" => $category
                ]);
            if(isset($category)){
            }
            else{
                return response()->json([
                    "success" => false,
                    "categories" => "Erreur contacter votre administrateur..."
                ]);
            }
        } catch (\Exception $th) {
            Log::alert("Erreur formulaire de création d'un article...");
        }
    }

    // Store article
    public function store(Request $request)
    {
        
        try{
            $request->validate([
                'entitled'=>'required',
                'description'=>'required',
                'couleur'=>'required',
                'code'=>'required',
                'type_stock'=>'required',
            ]);
            
            // Stock dans une instance du model article
            $articles = $this->articleRepository->created($request->all());
            

            if($articles){
                return response()->json([
                    "success" => true,
                    "message" => "Article enregistré avec success !!!",
                    "class" => "bg-success"
                ]);
            }
            else{
                return response()->json([
                    "success" => false,
                    "message" => "Article non enregistré...",
                    "class" => "bg-danger"
                ]);
            }
        }
        catch(ValidationException $e){

            // Recupérer les erreurs de validation
            $error = $e->validator->errors();

            return response()->json([
                "success" => false,
                "error" => $error,
            ]);
        }
    }


    //Show article
    public function show( $id_art){

        try {

            $article = $this->articleRepository->getById($id_art);
            // dd($article);
            if(isset($article)){

                return response()->json([
                    "success" => true,
                    "article" => $article,
                ]);

            }
            else{

                return response()->json([
                    "success" => false,
                    "article" => null,
                    "message" => "Cet Article n'existe pas...",
                ]);
                
            }
        }
        catch(Exception $e){
            return response()->json($e);
        }
    }

    //Update article
    public function update(Request $request, $id_art)
    {
        try {
            $request->validate([
                'entitled'=>'required',
                'description'=>'required',
                'couleur'=>'required',
                'code'=>'required',
                'type_stock'=>'required',
            ]);
            
            $article = $this->articleRepository->getById($id_art);
            
            if ($article) {

                $article = $this->articleRepository->updated($id_art, $request->all());
                
                if(isset($article)){
                    return response()->json([
                        "success" => $article,
                        "message" => "Modifications effectuées...",
                        "class" => "bg-success"
                    ]);
                }
                else{
                    return response()->json([
                        "success" => false,
                        "message" => "Modification echoué...",
                        "class" => "bg-danger"
                    ]);
                }
            }

            return response()->json([
                "success" => false,
                "message" => "Identifiant non valide....",
                "class" => "bg-danger"
            ]);

        }
        catch(ValidationException $e){

            // Recupérer les erreurs de validation
            $error = $e->validator->errors();

            return response()->json([
                "success" => false,
                "error" => $error,
            ]);
        }
    }

    // === WEB METHODS ===

    public function webIndex(Request $request)
    {
        $categories = $this->categorieRepository->getAll();
        return view('articles.index', compact('categories'));
    }

    public function ajaxIndex(Request $request)
    {
        $perPage  = $request->per_page ?: 20;
        $articles = $this->articleRepository->pagination($request->search, $perPage);

        return response()->json([
            'data' => $articles->getCollection()->map(fn($a) => [
                'id'               => $a->id,
                'entitled'         => $a->entitled,
                'code'             => $a->code,
                'categorie'        => $a->categories->name ?? '—',
                'categorie_id'     => $a->categorie_id,
                'unite'            => $a->unite,
                'prix_vente_detail'=> (float) $a->prix_vente_detail,
                'prix_vente_gros'  => (float) $a->prix_vente_gros,
                'prix_achat'       => (float) $a->prix_achat,
                'type_stock'       => $a->type_stock,
                'qte_alert'        => $a->qte_alert,
                'delete_blocker'   => $a->deleteBlocker(),
            ]),
            'meta' => [
                'current_page' => $articles->currentPage(),
                'last_page'    => $articles->lastPage(),
                'per_page'     => $articles->perPage(),
                'total'        => $articles->total(),
            ],
        ]);
    }

    public function webCreate()
    {
        $unites         = Unite::orderBy('nom')->get();
        $typesStock     = \App\Models\TypeStock::orderBy('nom')->get();
        $categories     = \App\Models\Categorie::orderBy('entitled')->get(['id', 'entitled']);
        return view('articles.create', compact('unites', 'typesStock', 'categories'));
    }

    public function webStore(Request $request)
    {
        $request->validate([
            'entitled'         => 'required|string',
            'code'             => 'required|string',
            'categorie_id'     => 'required|exists:categories,id',
            'type_stock'       => 'required|exists:type_stocks,nom',
            'qte_alert'        => 'required|integer|min:0',
            'prix_achat'       => 'required|numeric|min:1',
            'prix_vente_detail'=> 'required|numeric|min:1',
            'prix_vente_gros'  => 'required|numeric|min:1',
        ]);

        $data = $request->all();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('articles', 'public');
        }

        $this->articleRepository->created($data);
        return redirect()->route('articles.index')->with('success', 'Article créé avec succès.');
    }

    public function webEdit(int $id)
    {
        $article       = $this->articleRepository->getById($id);
        $unites        = Unite::orderBy('nom')->get();
        $typesStock    = \App\Models\TypeStock::orderBy('nom')->get();
        $categories    = \App\Models\Categorie::orderBy('entitled')->get(['id', 'entitled']);
        return view('articles.edit', compact('article', 'unites', 'typesStock', 'categories'));
    }

    public function webUpdate(Request $request, int $id)
    {
        $request->validate([
            'entitled'         => 'required|string',
            'code'             => 'required|string',
            'categorie_id'     => 'required|exists:categories,id',
            'type_stock'       => 'required|exists:type_stocks,nom',
            'qte_alert'        => 'required|integer|min:0',
            'prix_achat'       => 'required|numeric|min:1',
            'prix_vente_detail'=> 'required|numeric|min:1',
            'prix_vente_gros'  => 'required|numeric|min:1',
        ]);

        $data = $request->all();
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('articles', 'public');
        }

        $this->articleRepository->updated($id, $data);
        return redirect()->route('articles.index')->with('success', 'Article mis à jour.');
    }

    public function webDestroy(Request $request, int $id)
    {
        $article = $this->articleRepository->getById($id);

        if ($blocker = $article?->deleteBlocker()) {
            $message = 'Suppression impossible : ' . lcfirst($blocker);
            if ($request->expectsJson()) {
                return response()->json(['message' => $blocker, 'detail' => $message], 422);
            }
            return redirect()->route('articles.index')->with('error', $message);
        }

        $this->articleRepository->destroy($id);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Article supprimé.']);
        }
        return redirect()->route('articles.index')->with('success', 'Article supprimé.');
    }

    public function ajaxSearch(Request $request)
    {
        return response()->json(
            $this->articleRepository->search(
                $request->get('search', ''),
                $request->get('magasin')
            )
        );
    }

    //function destroy article
    public function destroy($id_art)
    {
        try {

            $article = $this->articleRepository->getById($id_art);

            if ($article) {

                if (!$article->deleteBlocker()) { // ni en stock ni vendu : on peut supprimer
                    $this->articleRepository->destroy($id_art);
                    return response()->json([
                        "success" => true,
                        "message" => "Article supprimé avec success !!!",
                        "class" => "bg-success"
                    ]);
                }

                return response()->json([
                    "success" => false,
                    "message" => "Impossible une opération a déjà été effectuée avec cet article",
                    "class" => "bg-info"
                ]);

            }else {
                return response()->json([
                    "success" => false,
                    "message" => "Erreur contacter votre administrateur !!!",
                    "class" => "bg-danger"
                ]);
            }

        }
        catch(Exception $e){
            return response()->json($e);
        }
    }
}
