<?php

namespace Database\Seeders;

use App\Models\Access_right;
use App\Models\Profil;
use Illuminate\Database\Seeder;

class AccessRightSeeder extends Seeder
{
    public function run(): void
    {
        $rights = [
            ['name' => 'Tableau de bord',               'code' => 'dashboard.view',               'description' => 'Accès au tableau de bord'],
            ['name' => 'Gestion des articles',           'code' => 'articles.manage',              'description' => 'Consulter, créer, modifier et supprimer des articles'],
            ['name' => 'Gestion des catégories',         'code' => 'categories.manage',            'description' => 'Consulter, créer, modifier et supprimer des catégories'],
            ['name' => 'Gestion des magasins',           'code' => 'magasins.manage',              'description' => 'Consulter, créer, modifier et supprimer des magasins'],
            ['name' => 'Gestion des utilisateurs',       'code' => 'users.manage',                 'description' => 'Consulter, créer, modifier et supprimer des utilisateurs'],
            ['name' => 'Gestion des clients',            'code' => 'clients.manage',               'description' => 'Consulter, créer, modifier et supprimer des clients'],
            ['name' => 'Gestion des fournisseurs',       'code' => 'fournisseurs.manage',          'description' => 'Consulter, créer, modifier et supprimer des fournisseurs'],
            ['name' => 'Gestion des ventes',             'code' => 'ventes.manage',                'description' => 'Consulter, créer, modifier et annuler des ventes'],
            ['name' => 'Gestion des approvisionnements', 'code' => 'approvisionnements.manage',    'description' => 'Consulter, créer et gérer les approvisionnements'],
            ['name' => 'Gestion du stock',               'code' => 'stock.manage',                 'description' => 'Consulter et ajuster le stock'],
            ['name' => 'Gestion des transferts',         'code' => 'transferts.manage',            'description' => 'Consulter et effectuer des transferts de stock'],
            ['name' => 'Gestion des paiements',          'code' => 'paiements.manage',             'description' => 'Consulter et enregistrer des paiements'],
        ];

        // Supprimer les anciens droits granulaires qui ne sont plus utilisés
        $newCodes = array_column($rights, 'code');
        Access_right::whereNotIn('code', $newCodes)->delete();

        foreach ($rights as $right) {
            Access_right::updateOrCreate(
                ['code' => $right['code']],
                ['name' => $right['name'], 'description' => $right['description']]
            );
        }

        // ─── Assigner les droits aux profils ─────────────────────────────────
        $allCodes = array_column($rights, 'code');

        $gestionnaireCodes = [
            'dashboard.view',
            'articles.manage',
            'categories.manage',
            'clients.manage',
            'ventes.manage',
            'stock.manage',
            'paiements.manage',
            'transferts.manage',
        ];

        $adminCodes = array_diff($allCodes, ['users.manage', 'magasins.manage']);

        $this->assignRightsToProfil('super_admin',  $allCodes);
        $this->assignRightsToProfil('admin',        $adminCodes);
        $this->assignRightsToProfil('gestionnaire', $gestionnaireCodes);
    }

    private function assignRightsToProfil(string $profilCode, array $rightCodes): void
    {
        $profil = Profil::where('code', $profilCode)->first();
        if (! $profil) return;

        $rightIds = Access_right::whereIn('code', $rightCodes)->pluck('id')->toArray();

        \DB::table('profil_access_right')->where('profil_id', $profil->id)->delete();

        foreach ($rightIds as $rightId) {
            \DB::table('profil_access_right')->insert([
                'profil_id'        => $profil->id,
                'access_rights_id' => $rightId,
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);
        }
    }
}
