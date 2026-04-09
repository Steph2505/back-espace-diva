<?php
 
namespace App\Repositories;
use Illuminate\Http\Request;
use App\Repositories\ResourceRepository;
use App\Models\Line_operation;
use App\Models\Article;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LinesOperation extends ResourceRepository
{

     public function __construct(Line_operation $line_operation) {
        $this->model = $line_operation;
    }

    public function getById($id)
    {
        return $this->model->with('magasins')->find($id);
    }

    public function getByOperation($id)
    {
        return $this->model->where('operation_id',$id)->get();
    }

    public function deleteLine($id)
    {
        return $this->model->where('id',$id)->delete();
    }


}
