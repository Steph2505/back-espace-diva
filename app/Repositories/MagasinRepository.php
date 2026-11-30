<?php
 
namespace App\Repositories;
use Illuminate\Http\Request;
use App\Repositories\ResourceRepository;
use App\Models\Magasin;
use Illuminate\Support\Facades\Auth;


 
class MagasinRepository extends ResourceRepository
{
     public function __construct(Magasin $magasin) {
        $this->model = $magasin;
    }

    //Get categorie by Id
    public function getById($id)
    {
        return $this->model->where('id',$id)->first();
    }

    //Get categorie all
    public function getAll()
    {
        return $this->model->get();
    }

    //created categorie
    public function created($data = array())
    {
        $magasin = new magasin();
        
        $magasin->entitled = $data['entitled'];
        $magasin->description = $data['description'];
        $magasin->localisation = $data['localisation'];
        $magasin->user_id = Auth::user()->id ?? null;

        if (isset($data['manager'])) {// Magasin est géré par un gestionnaire lambda
            $magasin->manager = $data['manager'];
        }
        else{// Sinon par le createur
            // $magasin->manager = $user->id;
        }
        $magasin->save();

        return $magasin;
    }

    //updated categegorie
    public function updated($id, $data = array())
    {
        unset($data['_token']);
        unset($data['_method']);
        return $this->model->where('id',$id)->update($data);
    }

    //Listing categ with pagination
    public function pagination($limit, $search = null){

        $user = Auth::user();

        $magasin = $this->model->with('users','managers')->withCount(\App\Models\Magasin::ACTIVITY_COUNTS);

        if(isset($magasin)){

            if($search){
                $magasin = $magasin->where(function ($query) use ($search){
                    $query->where('entitled','LIKE', "%$search%")
                          ->orWhere('localisation','LIKE', "%$search%");
                });
            }
            
            // Un utilisateur qui n'est pas super admin ne voit que ses magasins
            // (ses magasins sont dans la table de liaison user_magasin, plus dans une colonne JSON)
            if ($user && !$user->isSuperAdmin()) {
                $magasin = $magasin->whereIn('id', $user->getMagasinsIds());
            }

            return $magasin->paginate($limit);
        }

        return null;
    }


}
