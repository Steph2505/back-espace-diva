<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use Exception;
use Illuminate\Http\Request;
use App\Repositories\OperationRepository;
use App\Repositories\StockRepository;
use Illuminate\Validation\ValidationException;



class OperationController extends Controller
{
    protected $operationRepository;
    protected $stockRepository;

    public function __construct(OperationRepository $operationRepository, StockRepository $stockRepository) {
        $this->operationRepository = $operationRepository;
        $this->stockRepository = $stockRepository;
    }
    //


    public function index(Request $request){

        try {
            $search = $request->input('search');
            $perPage = $request->input('per_page', 10);
            $type = $request->input('type'); // null, 0 ou 1

            // Validation optionnelle
            if (!is_null($type) && !in_array((int)$type, [0, 1])) {
                return response()->json(['error' => 'Type invalide'], 400);
            }
            
            $operation = $this->operationRepository->pagination($search, (int) $perPage, (int) $type);
    
            if(isset($operation)){
    
                return response()->json([
                        "success" => true,
                        "request" => $request->input('type'),
                        "operations" => $operation->items(),
                        'meta' => [
                            'current_page' => $operation->currentPage(),
                            'last_page' => $operation->lastPage(),
                            'per_page' => $operation->perPage(),
                            'total' => $operation->total(),
                        ]
                    ]);
            }
            else{
                return response()->json([
                    "success" => false,
                    "operations" => "Erreur contacter votre administrateur..."
                ]);
            }
        } catch (\Exception $th) {
            //throw $th;
        }
    }

    public function getAjaxArticle( $magasin_id, $typeTrans ){
        // dd("bien");
        $operation = $this->operationRepository->ajaxArticle( $magasin_id, $typeTrans );
        
        if(isset($operation)){

            return response()->json([
                    "success" => true,
                    "article" => $operation
                ]);
        }
        else{
            return response()->json([
                "success" => false,
                "operations" => "Erreur contacter votre administrateur..."
            ]);
        }
    }


    // Store operation
    public function store(Request $request)
    {

        try{
            $request->validate([
                'ligneArticle'=>'required',
                'magasin_id'=>'required',
                'type_operation'=>'required',
                'reference'=>'required',
            ]);

            // Stock dans une instance du model operation
            $operations = $this->operationRepository->created($request->all());
            

            if($operations){
                return response()->json([
                    "success" => true,
                    "message" => "operation enregistré avec success !!!",
                    "class" => $operations
                ]);
            }
            else{
                return response()->json([
                    "success" => false,
                    "message" => "operation non enregistré...",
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


    //Show operation
    public function articleInStock($id_mag = null){
       
        try {
            $operation = $this->operationRepository->articleInStock($id_mag);
            if(isset($operation) && !empty($operation)){

                return response()->json([
                    "success" => true,
                    "data" => $operation,
                ]);

            }
            else{

                return response()->json([
                    "success" => false,
                    "data" => null,
                    "message" => "Aucun stock disponible pour cette sortie",
                ]);
                
            }
        }
        catch(Exception $e){
            return response()->json($e);
        }
    }

    //Get stock
    public function getStock(Request $request)
    {
        $perPage = $request->input('per_page', 15);
        $search = $request->input('search');
        $magasinId = $request->input('magasin_id');

        $query = Stock::with('articles', 'magasins');

        if ($search) {
            $query->whereHas('articles', function ($q) use ($search) {
                $q->where('entitled', 'LIKE', "%{$search}%");
            });
        }

        if ($magasinId) {
            $query->where('magasin_id', $magasinId);
        }

        $paginator = $query->paginate($perPage);

        return response()->json([
            'data' => $paginator->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ]
        ]);
    }

    //Show operation
    public function show( $id_art){

        try {

            $operation = $this->operationRepository->getById($id_art);

            if(isset($operation)){

                return response()->json([
                    "success" => true,
                    "operation" => $operation,
                ]);

            }
            else{

                return response()->json([
                    "success" => false,
                    "operation" => null,
                    "message" => "Cet operation n'existe pas...",
                ]);
                
            }
        }
        catch(Exception $e){
            return response()->json($e);
        }
    }

    //Update operation
    public function update(Request $request, $id_art)
    {
        try {

            $request->validate([
                'ligneArticle'=>'required',
                'magasin_id'=>'required',
                'type_operation'=>'required',
                'reference'=>'required',
            ]);

            $operation = $this->operationRepository->getById($id_art);
            if ($operation) {
                $operation = $this->operationRepository->updated($id_art, $request->all());
    
                if(isset($operation)){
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

    //function destroy operation
    public function destroy($id_art)
    {
        try {

            $operation = $this->operationRepository->getById($id_art);

            if ($operation) {

                if ( 1 > count($operation->magasins)) { // Attaché à aucun operation supprimer
                    $operation = $this->operationRepository->destroy($id_art);
                    return response()->json([
                        "success" => true,
                        "message" => "operation supprimé avec success !!!",
                        "class" => "bg-success"
                    ]);
                }

                return response()->json([
                    "success" => false,
                    "message" => "Impossible une opération a déjà été effectuée avec cet operation",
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
