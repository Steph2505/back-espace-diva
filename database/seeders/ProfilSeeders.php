<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Profil;

class ProfilSeeders extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Profil::create([
            'name' => 'Administrateur',
            'code' => 'ADMIN'
        ]);

        Profil::create([
            'name' => 'Gestionnaire',
            'code' => 'GEST'
        ]);

        Profil::create([
            'name' => 'super administrateur',
            'code' => 'SUPER_ADMIN'
        ]);
    }
}
