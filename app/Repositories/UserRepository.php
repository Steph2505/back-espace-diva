<?php
 
namespace App\Repositories;
use Illuminate\Http\Request;
use App\Repositories\ResourceRepository;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserRepository extends ResourceRepository
{
     public function __construct(User $user) {
        $this->model = $user;
    }

    //Get user by Id
    public function getById($id)
    {
        return $this->model->with('profils', 'magasins')->where('id',$id)->first();
    }

    //Get all user
    public function getAll()
    {
        return $this->model->with('profils', 'magasins')->get();
    }

    
    //created users
    public function created($data = array())
    {
        $user = new User();
        
        $user->name = $data['last_name'];
        $user->last_name = $data['last_name'];
        $user->first_name = $data['first_name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'] ?? null;
        $user->profil_id = $data['profil_id'];
        // Générer un mot de passe aléatoire sécurisé
        $password = Str::password(12, symbols: true);
        $user->password = Hash::make($password);
        $user->save();

        // Stocker le mot de passe en clair temporairement pour affichage
        $user->plain_password = $password;

        // Associer les magasins via la table pivot
        if (isset($data['magasin_ids']) && is_array($data['magasin_ids'])) {
            $user->magasins()->attach($data['magasin_ids']);
        }

        // Associer les droits d'accès
        if (isset($data['access_right_ids']) && is_array($data['access_right_ids'])) {
            $user->access_rights()->sync($data['access_right_ids']);
        }

        return $user;
    }

    //updated users
    public function updated($id, $data = array())
    {
        $user = $this->model->find($id);
        $user->name = $data['last_name'];
        $user->last_name = $data['last_name'];
        $user->first_name = $data['first_name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'];
        $user->profil_id = $data['profil_id'];
        $user->save();

        // Mettre à jour les magasins associés
        if (isset($data['magasin_ids']) && is_array($data['magasin_ids'])) {
            $user->magasins()->sync($data['magasin_ids']);
        } else {
            $user->magasins()->sync([]);
        }

        // Mettre à jour les droits d'accès
        if (isset($data['access_right_ids']) && is_array($data['access_right_ids'])) {
            $user->access_rights()->sync($data['access_right_ids']);
        } else {
            $user->access_rights()->sync([]);
        }

        return true;
    }

    //Listing users with pagination
    public function pagination($search = null, $perPage = 10){

        try {
            $users = $this->model->with(['profils', 'magasins'])->withCount(\App\Models\User::ACTIVITY_COUNTS);
    
            if(isset($users)){
    
                if($search){
                    $users = $users->where(function ($query) use ($search){
                        $query->where('name','LIKE', "%$search%")
                              ->orWhere('first_name','LIKE', "%$search%")
                              ->orWhere('last_name','LIKE', "%$search%")
                              ->orWhere('email','LIKE', "%$search%");
                    });
                }
                
                $users = $users->paginate($perPage);
                
                return $users;
            }
    
        } catch (\Exception $e) {
            Log::info("Error listing des users ". $e->getMessage() ." Lignes : ".$e->getLine().$e->getFile());
            return null;
            //throw $th;
        }
    }

    //Listing users with pagination
    public function changeStatus($id){

        try {
            $user = $this->model->find($id);
    
            if(isset($user)){

                $user->status = $user->status ? false : true;
                $user->save();
                
                return $user;
            }
    
        } catch (\Exception $e) {
            Log::info("Error change status users ". $e->getMessage() ." Lignes : ".$e->getLine().$e->getFile());
            return null;
            //throw $th;
        }
    }


}
