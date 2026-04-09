<?php
 
namespace App\Repositories;
use Illuminate\Http\Request;
use App\Repositories\ResourceRepository;
use App\Models\Stock;
use App\Models\Article;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StockRepository extends ResourceRepository
{

     public function __construct(Stock $stock) {
        $this->model = $stock;
    }

    public function getById($id)
    {
        return $this->model->with('magasins')->find($id);
    }

    public function getStock($mag_id, $art_id)
    {
        return $this->model->with('magasins')->where('magasin_id',$mag_id)->where('article_id',$art_id)->first();
    }

    public function articleInStock($mag_id = null)
    {
        if($mag_id){
            return $this->model->where('magasin_id',$mag_id)->where('qty_stock','>',0)->get();
        }else{
            return $this->model->where('qty_stock','>',0)->get();
        }
    }

    public function getAll($mag_id = null, $search = null)
    {
        $stocks = $this->model->with('magasins','articles');
                if ($mag_id && $mag_id != 'null') {
                    $stocks = $stocks->where('magasin_id',$mag_id);
                }
                if ($search) {
                    $stocks = $stocks->whereHas('articles', function($query) use ($search){
                        $query->where('entitled','LIKE',"%{$search}%");
                    });
                }
                if(!$mag_id && !$search) {
                    $stocks = $stocks->select('article_id', DB::raw('SUM(qty_stock) as qty_stock'))
                    ->groupBy('article_id');
                }
        $stocks = $stocks->get();
        return $stocks;
    }

}
