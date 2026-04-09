<?php
 
namespace App\Repositories;
use Illuminate\Http\Request;
use App\Repositories\ResourceRepository;
use App\Repositories\LinesOperation;
use App\Repositories\StockRepository;
use App\Models\Operation;
use App\Models\Article;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class Operationrepository extends ResourceRepository
{

    private $linesOperation;
    private $stockRepository;

    public function __construct(Operation $operation, LinesOperation $linesOperation, StockRepository $stockRepository) {
        $this->model = $operation;
        $this->linesOperation = $linesOperation;
        $this->stockRepository = $stockRepository;
    }

    public function getById($id)
    {
        return $this->model->with('magasins','ligneArticle.articles','users')->find($id);
    }

    public function articleInStock($id = null)
    {
        $arr = [];
        $articles = $this->stockRepository->articleInStock($id);

        if($articles){
            foreach ($articles as $article) {
                $arr[] = [
                    'id' => $article->article_id,
                    'stock' => $article->qty_stock,
                ];
            }
        }

        return $arr;
    }

    public function created($data = array())
    {

        DB::beginTransaction();

        try {
            
            $operation = new operation();
            $operation->magasin_id = $data['magasin_id'];                       
            $operation->user_id = Auth::user()->id ?? null;
            $operation->type_operation = $data['type_operation'];
            $operation->number_operation = 'OPER_'.Carbon::now()->format('iH_Y');
            $operation->reference = $data['reference'];
            $operation->status = $data['status'];

            $operation->save();

            if ($operation) {
                foreach ($data['ligneArticle'] as $line) {
                    $arrLine = [
                        "operation_id" => $operation->id,
                        "article_id" => $line['id']['id'],
                        "qty" => $line['qty'],
                        "user_id" => $operation->do_by
                    ];

                    $this->linesOperation->store($arrLine);
                    $stock = $this->stockRepository->getStock($operation->magasin_id, $arrLine['article_id']);
                    
                    if ( isset($data['status']) && $data['status'] === '1') {
                        if ($operation->type_operation === 0) {
                            if(!$stock){
                                $arrStock = [
                                    "magasin_id" => $operation->magasin_id,
                                    "article_id" => $line['id']['id'],
                                    "qty_stock" => $line['qty']
                                ];
                                $this->stockRepository->store($arrStock);
                            }else {
                                $arrStock = [
                                    "magasin_id" => $operation->magasin_id,
                                    "article_id" => $line['id']['id'],
                                    "qty_stock" => $line['qty'] + $stock->qty_stock
                                ];
                                $this->stockRepository->update($stock->id, $arrStock);
                            }
                        }else{
                                $arrStock = [
                                    "magasin_id" => $operation->magasin_id,
                                    "article_id" => $line['id']['id'],
                                    "qty_stock" => $stock->qty_stock - $line['qty']
                                ];
                                $this->stockRepository->update($stock->id, $arrStock);
                        }
                    }
                }


            }
            
            DB::commit();

            return true;
        } catch (\Exception $e) {
            Log::info("Error created ". $e->getMessage() ." Lignes : ".$e->getLine().$e->getFile());
            DB::rollBack();
            return null;
        }
    }

    
    //updated operation
    public function updated($id, $data = array())
    {
        try{
            $operation =  $this->model->find($id);
            $operation->magasin_id = $data['magasin_id'];                       
            $operation->user_id = Auth::user()->id ?? null;
            $operation->type_operation = $data['type_operation'];
            $operation->reference = $data['reference'];
            $operation->status = $data['status'];

            $operation->save();

            $lineOper =  $this->linesOperation->getByOperation($operation->id);
            if($lineOper){
                foreach ($lineOper as $lineSelect) {
                    $this->linesOperation->deleteLine($lineSelect->id);
                }
            }
            
            if ($operation) {
                foreach ($data['ligneArticle'] as $line) {
                    $arrLine = [
                        "operation_id" => $operation->id,
                        "article_id" => $line['id']['id'],
                        "qty" => $line['qty'],
                        "user_id" => $operation->do_by
                    ];

                    $this->linesOperation->store($arrLine);

                    $stock = $this->stockRepository->getStock($operation->magasin_id, $arrLine['article_id']);
                    
                    if (isset($data['status']) && $data['status'] === '1') {
                        if ($operation->type_operation === 0) {
                            if(!$stock){
                                $arrStock = [
                                    "magasin_id" => $operation->magasin_id,
                                    "article_id" => $line['id']['id'],
                                    "qty_stock" => $line['qty']
                                ];
                                $this->stockRepository->store($arrStock);
                            }else {
                                $arrStock = [
                                    "magasin_id" => $operation->magasin_id,
                                    "article_id" => $line['id']['id'],
                                    "qty_stock" => $line['qty'] + $stock->qty_stock
                                ];
                                $this->stockRepository->update($stock->id, $arrStock);
                            }
                        }else{
                                $arrStock = [
                                    "magasin_id" => $operation->magasin_id,
                                    "article_id" => $line['id']['id'],
                                    "qty_stock" => $stock->qty_stock - $line['qty']
                                ];
                                $this->stockRepository->update($stock->id, $arrStock);
                        }
                    }
                }


            }
            
            DB::commit();

            return true;
        } catch (\Exception $e) {
            Log::info("Error update opération ". $e->getMessage() ." Lignes : ".$e->getLine().$e->getFile());
            DB::rollBack();
            return null;
        }
    }

    //Listing des opération

    public function pagination($search = null, $perPage = 10, $type = null)
    {
        try {
            $query = $this->model->with('ligneArticle.articles', 'users', 'magasins');

           
            if ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('reference', 'LIKE', "%{$search}%")
                    ->orWhere('status', 'LIKE', "%{$search}%")
                    ->orWhere('number_operation', 'LIKE', "%{$search}%")
                    ->orWhereHas('magasins', function ($sub) use ($search) {
                        $sub->where('entitled', 'LIKE', "%{$search}%");
                    });
                });
            }

            if (in_array($type, [0, 1])) {
                $query->where('type_operation', $type);
            }

            $operations = $query->paginate($perPage);
            return $operations;

        } catch (\Exception $e) {
            Log::error("Erreur dans pagination: " . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);

            return $this->model->paginate($perPage);
        }
    }

    
    public function ajaxArticle($magasin_id, $typeTrans){
        
        $allArticle = Article::get();
        // dd($allArticle);
        $stateArticle = [];
        foreach($allArticle as $article) {
            $operation = $this->model->where('article_id', $article->id)->where('magasin_id', $magasin_id)->where('type_operation', $typeTrans)->first();
            if ($operation) {
                $stateArticle[]=[
                    'id' => $article->id,
                    'name' => $article->entitled,
                    'stock' => $operation->stock,
                ];
            }

            if(!$operation && $typeTrans === '0')
            {
                $stateArticle[]=[
                    'id' => $article->id,
                    'name' => $article->entitled,
                    'stock' => 0,
                ];
            }
        }

        if(count($stateArticle) > 0){
            return $stateArticle;
        }

        return null;
    }

}
