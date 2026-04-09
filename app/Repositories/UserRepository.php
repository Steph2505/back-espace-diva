<?php
 
namespace App\Repositories;
use Illuminate\Http\Request;
use App\Repositories\ResourceRepository;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class UserRepository extends ResourceRepository
{
     public function __construct(User $user) {
        $this->model = $user;
    }

    //Get user by Id
    public function getById($id)
    {
        return $this->model->with('profils')->where('id',$id)->first();
    }

    //Get all user
    public function getAll()
    {
        return $this->model->with('profils')->get();
    }

    
    //created users
    public function created($data = array())
    {
        $user = new User();
        
        $user->name = $data['last_name'];
        $user->last_name = $data['last_name'];
        $user->first_name = $data['first_name'];
        $user->email = $data['email'];
        $user->phone = $data['phone'];
        $user->profil_id = $data['profil_id'];
        $user->magasins = json_encode($data['magasins']);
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
        $user->magasins = json_encode($data['magasins']);
        return $user->save();
    }

    //Listing users with pagination
    public function pagination($search = null){

        try {
            $users = $this->model->with('profils');
    
            if(isset($users)){
    
                if($search){
                    $users = $users->where(function ($query) use ($search){
                        $query->where('name','LIKE', "%$search%");
                    });
                }
                
                $users = $users->get();
                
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
