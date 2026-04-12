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
            // Dashboard
            ['name' => 'Voir le tableau de bord',    'code' => 'dashboard.view',                'description' => 'Accès au tableau de bord'],

            // Articles
            ['name' => 'Voir les articles',          'code' => 'articles.view',                 'description' => 'Consulter la liste des articles'],
            ['name' => 'Créer un article',           'code' => 'articles.create',               'description' => 'Ajouter un nouvel article'],
            ['name' => 'Modifier un article',        'code' => 'articles.edit',                 'description' => 'Mettre à jour un article existant'],
            ['name' => 'Supprimer un article',       'code' => 'articles.delete',               'description' => 'Supprimer un article'],

            // Catégories
            ['name' => 'Voir les catégories',        'code' => 'categories.view',               'description' => 'Consulter les catégories'],
            ['name' => 'Créer une catégorie',        'code' => 'categories.create',             'description' => 'Ajouter une catégorie'],
            ['name' => 'Modifier une catégorie',     'code' => 'categories.edit',               'description' => 'Modifier une catégorie'],
            ['name' => 'Supprimer une catégorie',    'code' => 'categories.delete',             'description' => 'Supprimer une catégorie'],

            // Magasins
            ['name' => 'Voir les magasins',          'code' => 'magasins.view',                 'description' => 'Consulter les magasins'],
            ['name' => 'Créer un magasin',           'code' => 'magasins.create',               'description' => 'Ajouter un magasin'],
            ['name' => 'Modifier un magasin',        'code' => 'magasins.edit',                 'description' => 'Modifier un magasin'],
            ['name' => 'Supprimer un magasin',       'code' => 'magasins.delete',               'description' => 'Supprimer un magasin'],

            // Utilisateurs
            ['name' => 'Voir les utilisateurs',      'code' => 'users.view',                    'description' => 'Consulter les utilisateurs'],
            ['name' => 'Créer un utilisateur',       'code' => 'users.create',                  'description' => 'Ajouter un utilisateur'],
            ['name' => 'Modifier un utilisateur',    'code' => 'users.edit',                    'description' => 'Modifier un utilisateur'],
            ['name' => 'Supprimer un utilisateur',   'code' => 'users.delete',                  'description' => 'Supprimer un utilisateur'],

            // Clients
            ['name' => 'Voir les clients',           'code' => 'clients.view',                  'description' => 'Consulter les clients'],
            ['name' => 'Créer un client',            'code' => 'clients.create',                'description' => 'Ajouter un client'],
            ['name' => 'Modifier un client',         'code' => 'clients.edit',                  'description' => 'Modifier un client'],
            ['name' => 'Supprimer un client',        'code' => 'clients.delete',                'description' => 'Supprimer un client'],

            // Fournisseurs
            ['name' => 'Voir les fournisseurs',      'code' => 'fournisseurs.view',             'description' => 'Consulter les fournisseurs'],
            ['name' => 'Créer un fournisseur',       'code' => 'fournisseurs.create',           'description' => 'Ajouter un fournisseur'],
            ['name' => 'Modifier un fournisseur',    'code' => 'fournisseurs.edit',             'description' => 'Modifier un fournisseur'],
            ['name' => 'Supprimer un fournisseur',   'code' => 'fournisseurs.delete',           'description' => 'Supprimer un fournisseur'],

            // Ventes
            ['name' => 'Voir les ventes',            'code' => 'ventes.view',                   'description' => 'Consulter les ventes'],
            ['name' => 'Créer une vente',            'code' => 'ventes.create',                 'description' => 'Enregistrer une vente'],
            ['name' => 'Modifier une vente',         'code' => 'ventes.edit',                   'description' => 'Modifier une vente'],
            ['name' => 'Annuler une vente',          'code' => 'ventes.delete',                 'description' => 'Annuler / supprimer une vente'],

            // Approvisionnements
            ['name' => 'Voir les approvisionnements','code' => 'approvisionnements.view',       'description' => 'Consulter les approvisionnements'],
            ['name' => 'Créer un approvisionnement', 'code' => 'approvisionnements.create',     'description' => 'Enregistrer un approvisionnement'],
            ['name' => 'Modifier un approvisionnement','code' => 'approvisionnements.edit',     'description' => 'Modifier un approvisionnement'],
            ['name' => 'Supprimer un approvisionnement','code' => 'approvisionnements.delete',  'description' => 'Supprimer un approvisionnement'],

            // Stock
            ['name' => 'Voir le stock',              'code' => 'stock.view',                    'description' => 'Consulter le stock'],
            ['name' => 'Gérer le stock',             'code' => 'stock.manage',                  'description' => 'Ajuster et gérer le stock'],

            // Transferts
            ['name' => 'Voir les transferts',        'code' => 'transferts.view',               'description' => 'Consulter les transferts de stock'],
            ['name' => 'Créer un transfert',         'code' => 'transferts.create',             'description' => 'Effectuer un transfert de stock'],

            // Paiements
            ['name' => 'Voir les paiements',         'code' => 'paiements.view',                'description' => 'Consulter les paiements'],
            ['name' => 'Enregistrer un paiement',    'code' => 'paiements.create',              'description' => 'Enregistrer un paiement'],
        ];

        foreach ($rights as $right) {
            Access_right::firstOrCreate(
                ['code' => $right['code']],
                ['name' => $right['name'], 'description' => $right['description']]
            );
        }

        // ─── Assigne les droits aux profils ───────────────────────────────────
        $allCodes         = array_column($rights, 'code');
        $gestionnaireCodes = [
            'dashboard.view',
            'articles.view',
            'categories.view',
            'clients.view',   'clients.create',   'clients.edit',
            'ventes.view',    'ventes.create',
            'stock.view',
            'paiements.view', 'paiements.create',
            'transferts.view',
        ];
        $adminCodes = array_diff($allCodes, ['users.delete', 'magasins.delete']);

        $this->assignRightsToProfil('super_admin',   $allCodes);
        $this->assignRightsToProfil('admin',         $adminCodes);
        $this->assignRightsToProfil('gestionnaire',  $gestionnaireCodes);
    }

    private function assignRightsToProfil(string $profilCode, array $rightCodes): void
    {
        $profil = Profil::where('code', $profilCode)->first();
        if (! $profil) {
            return;
        }

        $rightIds = Access_right::whereIn('code', $rightCodes)->pluck('id')->toArray();

        foreach ($rightIds as $rightId) {
            \DB::table('profil_access_right')->updateOrInsert(
                ['profil_id' => $profil->id, 'access_rights_id' => $rightId],
                ['created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
