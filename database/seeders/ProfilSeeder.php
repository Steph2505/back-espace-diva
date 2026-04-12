<?php

namespace Database\Seeders;

use App\Models\Profil;
use Illuminate\Database\Seeder;

class ProfilSeeder extends Seeder
{
    public function run(): void
    {
        $profils = [
            ['name' => 'Super Administrateur', 'code' => 'super_admin'],
            ['name' => 'Administrateur',        'code' => 'admin'],
            ['name' => 'Gestionnaire',          'code' => 'gestionnaire'],
        ];

        foreach ($profils as $profil) {
            Profil::firstOrCreate(
                ['code' => $profil['code']],
                ['name' => $profil['name']]
            );
        }
    }
}
