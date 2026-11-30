<?php

namespace App\Http\Controllers;

use Exception;
use Illuminate\Http\Request;
use App\Repositories\UserRepository;
use App\Handlers\UserHandler;
use App\Mail\BienvenueMail;
use App\Models\Profil;
use App\Models\User;
use App\Models\Magasin;
use App\Models\Access_right;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;



class UserController extends Controller
{
    protected $userRepository;
    protected $userHandler;

    public function __construct(UserRepository $userRepository, UserHandler $userHandler) {
        $this->userRepository = $userRepository;
        $this->userHandler = $userHandler;
    }
    //

    public function verifylog($user){
        if ($user->status) {
            // connecter ce user
            Auth::login($user);
            // Création du token d'API pour l'utilisateur
            $token = $user->createToken('token_name')->plainTextToken;

            $profil = Profil::where('id',$user->profil_id)->first();
            $user->profil_name = $profil->name;
            $user->profil_code = $profil->code;
                
            return response()->json([
                'success' => true,
                'data' => $user,
                'token' => $token,
                // 'redirect_url' => route('dashboard_admin', ['id' => $user])
            ]);

        }else{
            return response()->json([
                'success' => false,
                'message' => "Ce compte a été bloqué...",
            ]);
        }
    }

    //Login
    public function login(Request $request){

        try {
            $request->validate([
                'identifiant' => 'required',
                'password' => 'required|string|min:8'
            ],
            [
                'error' => 'Erreur...',
            ]);
            
            $user = User::where('email', $request->identifiant)->first();

            if (($user && Hash::check($request->password, $user->password))) {
                return $this->verifylog($user);
            }

            $user = User::where('name', $request->identifiant)->first();

            if ($user && Hash::check($request->password, $user->password)) {
                return $this->verifylog($user);
            }

            return response()->json([
                'success' => false,
                'message' => 'Les informations d\'identification ne sont pas correctes.',
            ]);
           
        } catch (ValidationException $e) {
            // Récupérer les erreurs
            $errors = $e->validator->errors();

            // Retourner les erreurs en réponse JSON ou autre objet
            return response()->json([
                'success' => false,
                'message' => 'Erreur de connexion',
                'errors' => $errors
            ], 422);
        }
    }

    public function index($search = null){

        $user = $this->userRepository->pagination($search);

        if(isset($user)){

            return response()->json([
                    "success" => true,
                    "users" => $user
                ]);
        }
        else{
            return response()->json([
                "success" => false,
                "users" => "Erreur contacter votre administrateur..."
            ]);
        }
    }


    // Store users
    public function store(Request $request)
    {

        try{
            $request->validate([
                'last_name'=>'required',
                'first_name'=>'required',
                'email'=>'required|unique:users,email',
                'phone'=>'required',
                'profil_id'=>'required',
                // 'name'=>'required',
            ]);

            // Stock dans une instance du model User
            $user = $this->userRepository->created($request->all());
            
            //Vérification des données avant stockage
            $result = $this->userHandler->store($user);

            if($result){
                return response()->json([
                    "success" => true,
                    "message" => "Utilisateur enregistré avec success !!!",
                    "class" => "bg-success"
                ]);
            }
            else{
                return response()->json([
                    "success" => false,
                    "message" => "Utilisateur non enregistré...",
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


    //Show user
    public function show( $id_user ){

        try {

            $user = $this->userRepository->getById($id_user);

            if(isset($user)){

                return response()->json([
                    "success" => true,
                    "user" => $user,
                ]);

            }
            else{

                return response()->json([
                    "success" => false,
                    "user" => null,
                ]);
                
            }
        }
        catch(Exception $e){
            return response()->json($e);
        }
    }

    //Update user
    public function update(Request $request, $id_user)
    {
        try {

            $request->validate([
                'last_name'=>'required',
                'first_name'=>'required',
                'email'=>'required',
                'phone'=>'required',
                'profil_id'=>'required',
                // 'name'=>'required',
            ]);

            $user = $this->userRepository->getById($id_user);

            if ($user) {
                
                $user = $this->userRepository->updated($id_user, $request->all());
    
                if(isset($user)){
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

    //function destroy user
    public function destroy($id_user)
    {
        try {

            $user = $this->userRepository->getById($id_user);
            if ($user) {
                // $all_users = $this->userRepository->destroy($id_user)
                return response()->json([
                    "alert" => "Utilisateur supprimer avec success !!!"
                ]);
            }else {
                return response()->json([
                    "alert" => "Erreur contacter votre administrateur !!!"
                ]);
            }

        }
        catch(Exception $e){
            return response()->json($e);
        }
    }

    //function get profil by user id
    public function profilAll(Request $request)
    {
        try {

            $profils = Profil::all();
            if ($profils) {
                return response()->json([
                    "success" => true,
                    "profils" => $profils
                ]);
            }else {
                 return response()->json([
                    "success" => false,
                    "profils" => []
                ]);
            }

        }
        catch(Exception $e){
            return response()->json($e);
        }
    }

    // === WEB METHODS ===

    public function webIndex(Request $request)
    {
        $profils      = Profil::all();
        $magasins     = Magasin::orderBy('entitled')->get();
        $accessRights = Access_right::orderBy('name')->get();
        return view('users.index', compact('profils', 'magasins', 'accessRights'));
    }

    public function ajaxIndex(Request $request)
    {
        $users = $this->userRepository->pagination($request->search, $request->per_page ?: 15);
        $users->load('magasins', 'access_rights');

        $actorId    = \Illuminate\Support\Facades\Auth::id();
        $superAdmins = User::whereHas('profils', fn ($q) => $q->where('code', 'super_admin'))->count();
        $activeSuperAdmins = User::where('status', true)->whereHas('profils', fn ($q) => $q->where('code', 'super_admin'))->count();
        
        return response()->json([
            'data' => $users->getCollection()->map(fn($u) => [
                'id'               => $u->id,
                'first_name'       => $u->first_name,
                'last_name'        => $u->last_name,
                'email'            => $u->email,
                'phone'            => $u->phone,
                'profil_id'        => $u->profil_id,
                'profil_name'      => $u->profils?->name ?? '—',
                'profil_code'      => $u->profils?->code,
                'status'           => (bool) $u->status,
                'magasins'         => $u->magasins->map(fn($m) => ['id' => $m->id, 'entitled' => $m->entitled]),
                'magasin_ids'      => $u->magasins->pluck('id'),
                'access_right_ids' => $u->access_rights->pluck('id'),
                'delete_blocker'   => $u->deleteBlocker($actorId, $superAdmins),
                'status_blocker'   => $u->statusBlocker($actorId, $activeSuperAdmins),
            ]),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page'    => $users->lastPage(),
                'per_page'     => $users->perPage(),
                'total'        => $users->total(),
            ],
        ]);
    }

    public function webStore(Request $request)
    {
        $request->validate([
            'last_name'          => 'required|string',
            'first_name'         => 'required|string',
            'email'              => 'required|email|unique:users,email',
            'profil_id'          => 'required|exists:profils,id',
            'magasin_ids'        => 'required|array|min:1',
            'magasin_ids.*'      => 'exists:magasins,id',
            'access_right_ids'   => 'nullable|array',
            'access_right_ids.*' => 'exists:access_rights,id',
        ], [
            'magasin_ids.required' => 'Veuillez associer au moins un magasin.',
            'magasin_ids.min'      => 'Veuillez associer au moins un magasin.',
        ]);

        // created() génère le mot de passe, le hash, sauvegarde l'utilisateur
        // et expose le mot de passe en clair dans $user->plain_password
        $user = $this->userRepository->created($request->all());

        // Envoi du mail de bienvenue avec les identifiants
        $mailEnvoye = true;
        try {
            Mail::to($user->email)->send(new BienvenueMail($user, $user->plain_password));
        } catch (\Throwable $e) {
            $mailEnvoye = false;
            \Log::warning('Échec envoi mail bienvenue : ' . $e->getMessage());
        }

        if ($mailEnvoye) {
            return back()->with('success', 'Utilisateur créé avec succès. Un email avec ses identifiants lui a été envoyé.');
        }

        // Le mail n'est pas parti : sans cela, personne ne connaîtrait le mot de passe généré.
        // Il est affiché UNE seule fois à l'administrateur, pour qu'il le transmette lui-même.
        return back()->with('warning', "Utilisateur créé, mais l'e-mail n'a pas pu être envoyé (serveur de messagerie injoignable). "
            . "Mot de passe temporaire à lui transmettre : {$user->plain_password}");
    }

    public function webUpdate(Request $request, int $id)
    {
        $request->validate([
            'last_name'          => 'required|string',
            'first_name'         => 'required|string',
            'email'              => 'required|email|unique:users,email,' . $id,
            'profil_id'          => 'required|exists:profils,id',
            'magasin_ids'        => 'required|array|min:1',
            'magasin_ids.*'      => 'exists:magasins,id',
            'access_right_ids'   => 'nullable|array',
            'access_right_ids.*' => 'exists:access_rights,id',
        ], [
            'magasin_ids.required' => 'Veuillez associer au moins un magasin.',
            'magasin_ids.min'      => 'Veuillez associer au moins un magasin.',
        ]);

        $this->userRepository->updated($id, $request->all());
        return back()->with('success', 'Utilisateur mis à jour.');
    }

    public function webDestroy(Request $request, int $id)
    {
        $user = $this->userRepository->getById($id);

        if (!$user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Utilisateur introuvable.'], 404)
                : back()->withErrors(['user' => 'Utilisateur introuvable.']);
        }

        if ($blocker = $user->deleteBlocker(\Illuminate\Support\Facades\Auth::id())) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $blocker], 422);
            }
            return back()->withErrors(['user' => 'Suppression impossible : ' . $blocker]);
        }

        // Retire les accès, les affectations de magasins et les jetons d'API avant de supprimer le compte
        $user->access_rights()->detach();
        $user->magasins()->detach();
        $user->tokens()->delete();
        $user->delete();

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Utilisateur supprimé.']);
        }
        return back()->with('success', 'Utilisateur supprimé.');
    }

    public function webChangeStatus(Request $request, int $id)
    {
        $user = $this->userRepository->getById($id);

        if (!$user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Utilisateur introuvable.'], 404)
                : back()->withErrors(['user' => 'Utilisateur introuvable.']);
        }

        if ($blocker = $user->statusBlocker(\Illuminate\Support\Facades\Auth::id())) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $blocker], 422);
            }
            return back()->withErrors(['user' => $blocker]);
        }

        $updated = $this->userRepository->changeStatus($id);
        $message = $updated->status ? 'Compte activé.' : 'Compte bloqué.';

        if ($request->expectsJson()) {
            return response()->json(['message' => $message, 'status' => (bool) $updated->status]);
        }
        return back()->with('success', $message);
    }

    //function get change by user id
    public function changeStatus($id)
    {
        try {

            $status = $this->userRepository->changeStatus($id);
            if ($status) {
                return response()->json([
                    "success" => true,
                    "message" => 'Status mis à jour avec success'
                ]);
            }else {
                 return response()->json([
                    "success" => false,
                    "message" => 'Echèc mise à jour'
                ]);
            }

        }
        catch(Exception $e){
            return response()->json([
                    "success" => false,
                    "message" => 'Echèc mise à jour',
                    "error" => $e,
            ]);
        }
    }
}
