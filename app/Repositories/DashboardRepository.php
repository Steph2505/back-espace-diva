<?php

Namespace App\Repositories;

use App\Models\Article;
use App\Models\Categorie;
use App\Models\Magasin;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardRepository
{
    public function getStats()
    {
        try {
            $user = Auth::user();
            $profilId = $user->profil_id;
            
            // Compter les éléments
            $articlesCount = Article::count();
            $categoriesCount = Categorie::count();
            $usersCount = User::count();
            
            // Compter les magasins selon le profil
            if ($profilId === 3) {
                $userMagasins = json_decode($user->magasins, true) ?? [];
                $magasinsCount = count($userMagasins);
            } else {
                $userMagasins = null;
                $magasinsCount = Magasin::count();
            }
        
            // Récupérer les stocks par magasin avec rupture
            $ruptureByMagasinQuery = Magasin::with(['stocks' => function($query) {
                $query->where('qty_stock', '<=', 0)
                    ->with('articles:id,entitled,couleur,code');
            }]);
            
            // Si profil_id === 3, filtrer uniquement les magasins de l'utilisateur
            if ($profilId === 3 && !empty($userMagasins)) {
                $ruptureByMagasinQuery->whereIn('id', $userMagasins);
            }
            
            $ruptureByMagasin = $ruptureByMagasinQuery->get()
                ->map(function($magasin) {
                    return [
                        'magasin' => $magasin->entitled,
                        'magasin_id' => $magasin->id,
                        'total_ruptures' => $magasin->stocks->count(),
                        'articles_en_rupture' => $magasin->stocks->map(function($stock) {
                            return [
                                'id' => $stock->articles->id,
                                'entitled' => $stock->articles->entitled,
                                'couleur' => $stock->articles->couleur,
                                'code' => $stock->articles->code,
                                'magasin' => $stock->magasins->entitled,
                                'stock' => $stock->qty_stock
                            ];
                        })
                    ];
                })
                ->filter(function($magasin) {
                    return $magasin['total_ruptures'] > 0;
                })
                ->values();
        
            return [
                'users' => $usersCount,
                'articles' => $articlesCount,
                'categories' => $categoriesCount,
                'magasins' => $magasinsCount,
                'rupture_by_magasin' => $ruptureByMagasin,
                'profil_id' => $profilId,
            ];
            
        } catch (Exception $th) {
            Log::alert("Error dashboard repository: " . $th->getMessage());
            return null;
        }
    }
}
