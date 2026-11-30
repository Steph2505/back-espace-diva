<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use App\Repositories\CategorieRepository;
use Illuminate\Validation\ValidationException;



class CategorieController extends Controller
{
    protected $categorieRepository;

    public function __construct(CategorieRepository $categorieRepository) {
        $this->categorieRepository = $categorieRepository;
    }
    //


    public function index($limit, $search = null){

        $categorie = $this->categorieRepository->pagination($limit, $search);

        if(isset($categorie)){

            return response()->json([
                    "success" => true,
                    "categories" => $categorie
                ]);
        }
        else{
            return response()->json([
                "success" => false,
                "categories" => "Erreur contacter votre administrateur..."
            ]);
        }
    }


    // Store categorie
    public function store(Request $request)
    {

        try{
            $request->validate([
                'entitled'=>'required|min:3|max:12',
                'code'=>'required|min:3',
            ]);

            // Stock dans une instance du model Categorie
            $categories = $this->categorieRepository->created($request->all());
            

            if($categories){
                return response()->json([
                    "success" => true,
                    "message" => "Catégorie enregistrée avec success !!!",
                    "class" => "bg-success"
                ]);
            }
            else{
                return response()->json([
                    "success" => false,
                    "message" => "Catégorie non enregistrée...",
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


    //Show categorie
    public function show( $id_cat){

        try {

            $categorie = $this->categorieRepository->getById($id_cat);

            if(isset($categorie)){

                return response()->json([
                    "success" => true,
                    "categorie" => $categorie,
                ]);

            }
            else{

                return response()->json([
                    "success" => false,
                    "categorie" => null,
                    "message" => "Cet catégorie n'existe pas...",
                ]);
                
            }
        }
        catch(Exception $e){
            return response()->json($e);
        }
    }

    //Update Categorie
    public function update(Request $request, $id_cat)
    {
        try {

            $request->validate([
                'entitled'=>'required|min:3|max:12',
                'code'=>'required|min:3',
            ]);

            $categorie = $this->categorieRepository->getById($id_cat);

            if ($categorie) {

                $categorie = $this->categorieRepository->updated($id_cat, $request->all());
    
                if(isset($categorie)){
                    return response()->json([
                        "success" => true,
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
        return view('categories.index');
    }

    public function ajaxIndex(Request $request)
    {
        $categories = $this->categorieRepository->pagination($request->per_page ?: 50, $request->input('search'));

        return response()->json([
            'data' => $categories->getCollection()->map(fn($c) => [
                'id'             => $c->id,
                'entitled'       => $c->entitled,
                'code'           => $c->code,
                'articles_count' => $c->articles_count,
                'delete_blocker' => $c->deleteBlocker(),
            ]),
            'meta' => [
                'current_page' => $categories->currentPage(),
                'last_page'    => $categories->lastPage(),
                'per_page'     => $categories->perPage(),
                'total'        => $categories->total(),
            ],
        ]);
    }

    public function ajaxShow(int $id)
    {
        $categorie = \App\Models\Categorie::find($id);
        if (!$categorie) {
            return response()->json(['data' => null], 404);
        }

        return response()->json([
            'data' => [
                'id'             => $categorie->id,
                'entitled'       => $categorie->entitled,
                'code'           => $categorie->code,
            ],
        ]);
    }

    public function webStore(Request $request)
    {
        $request->validate([
            'entitled'       => 'required|string|max:100',
            'code'           => 'required|string',
        ]);

        $categorie = $this->categorieRepository->created($request->all());

        if ($request->expectsJson()) {
            return response()->json([
                'id'              => $categorie->id,
                'entitled'        => $categorie->entitled,
                'code'            => $categorie->code,
            ], 201);
        }

        return back()->with('success', 'Catégorie créée avec succès.');
    }

    public function webUpdate(Request $request, int $id)
    {
        $request->validate([
            'entitled'       => 'required|string|max:100',
            'code'           => 'required|string',
        ]);

        $this->categorieRepository->updated($id, $request->only(['entitled', 'code']));

        return back()->with('success', 'Catégorie mise à jour.');
    }

    public function webDestroy(Request $request, int $id)
    {
        $cat = $this->categorieRepository->getById($id);

        if ($cat) {
            // getById charge la relation « article » : on recompte pour inclure les articles liés
            $cat->unsetRelation('article');
            unset($cat->articles_count);
        }

        if ($blocker = $cat?->deleteBlocker()) {
            $message = 'Suppression impossible : ' . lcfirst($blocker);
            if ($request->expectsJson()) {
                return response()->json(['message' => $blocker, 'detail' => $message], 422);
            }
            return back()->withErrors(['cat' => $message]);
        }

        $this->categorieRepository->destroy($id);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Catégorie supprimée.']);
        }
        return back()->with('success', 'Catégorie supprimée.');
    }

    //function destroy categorie
    public function destroy($id_cat)
    {
        try {

            $categorie = $this->categorieRepository->getById($id_cat);

            if ($categorie) {

                if (!$categorie->deleteBlocker()) { // utilisée par aucun article : suppression possible
                    $categorie = $this->categorieRepository->destroy($id_cat);
                    return response()->json([
                        "success" => true,
                        "message" => "Catégorie supprimer avec success !!!",
                        "class" => "bg-success"
                    ]);
                }

                return response()->json([
                    "success" => false,
                    "message" => "Impossible cet catégorie appartient déjà à un article",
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
