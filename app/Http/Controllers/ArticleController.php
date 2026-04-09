<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use App\Repositories\ArticleRepository;
use App\Repositories\CategorieRepository;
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


    public function create(Request $request){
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
                'categorie_id'=>'required',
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
                'categorie_id'=>'required',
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

    //function destroy article
    public function destroy($id_art)
    {
        try {

            $article = $this->articleRepository->getById($id_art);

            if ($article) {

                if ( 1 > count($article->magasins)) { // Attaché à aucun article supprimer
                    $article = $this->articleRepository->destroy($id_art);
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
