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
        
        $article->entitled = $data['entitled'];
        $article->description = $data['description'];
        $article->couleur = $data['couleur'];
        $article->code = $data['code'];
        $article->type_stock = $data['type_stock'];
        $article->categorie_id = $data['categorie_id'];
        $article->user_id = Auth::user()->id;
        return  $article->save();
    }

    
    //updated Article
    public function updated($id, $data = array())
    {
        $article =  $this->model->where('id',$id)->first();

        $article->entitled = $data['entitled'];
        $article->description = $data['description'];
        $article->couleur = $data['couleur'];
        $article->code = $data['code'];
        $article->type_stock = $data['type_stock'];
        $article->categorie_id = $data['categorie_id'];
        $article->user_id = Auth::user()->id;

        return  $article->save();
    }

    //Listing categ with pagination
    public function pagination($search = null, $perPage){

        $article = $this->model->with('categories');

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

}
