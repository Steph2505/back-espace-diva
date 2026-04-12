<?php

namespace Database\Seeders;

use App\Models\Magasin;
use App\Models\Profil;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ─── Magasins ─────────────────────────────────────────────────────────
        $magasin1 = Magasin::firstOrCreate(
            ['entitled' => 'Magasin Central'],
            ['description' => 'Magasin principal', 'localisation' => 'Dakar']
        );
        $magasin2 = Magasin::firstOrCreate(
            ['entitled' => 'Magasin Nord'],
            ['description' => 'Antenne nord', 'localisation' => 'Saint-Louis']
        );
        Magasin::firstOrCreate(
            ['entitled' => 'Boutique ED'],
            ['description' => 'Boutique Espace DIVA — ventes directes', 'localisation' => 'Dakar']
        );

        // ─── Profils ──────────────────────────────────────────────────────────
        $superAdminProfil  = Profil::where('code', 'super_admin')->first();
        $adminProfil       = Profil::where('code', 'admin')->first();
        $gestionnaireProfil = Profil::where('code', 'gestionnaire')->first();

        // ─── Utilisateurs ─────────────────────────────────────────────────────
        $superAdmin = User::firstOrCreate(
            ['email' => 'superadmin@diva.sn'],
            [
                'name'       => 'Super Admin',
                'first_name' => 'Super',
                'last_name'  => 'Admin',
                'password'   => Hash::make('password'),
                'phone'      => 770000001,
                'status'     => true,
                'profil_id'  => $superAdminProfil?->id,
            ]
        );

        $admin = User::firstOrCreate(
            ['email' => 'admin@diva.sn'],
            [
                'name'       => 'Admin Diva',
                'first_name' => 'Admin',
                'last_name'  => 'Diva',
                'password'   => Hash::make('password'),
                'phone'      => 770000002,
                'status'     => true,
                'profil_id'  => $adminProfil?->id,
            ]
        );

        $gestionnaire = User::firstOrCreate(
            ['email' => 'gestionnaire@diva.sn'],
            [
                'name'       => 'Gestionnaire Central',
                'first_name' => 'Gestionnaire',
                'last_name'  => 'Central',
                'password'   => Hash::make('password'),
                'phone'      => 770000003,
                'status'     => true,
                'profil_id'  => $gestionnaireProfil?->id,
            ]
        );

        // ─── Assignation des magasins ──────────────────────────────────────────
        // Super admin n'a pas besoin d'affectation (accès global)
        $admin->magasins()->syncWithoutDetaching([$magasin1->id, $magasin2->id]);
        $gestionnaire->magasins()->syncWithoutDetaching([$magasin1->id]);
    }
}
