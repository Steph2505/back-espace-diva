<?php

namespace Database\Seeders;

use App\Models\Fournisseur;
use Illuminate\Database\Seeder;

class FournisseurSeeder extends Seeder
{
    public function run(): void
    {
        Fournisseur::firstOrCreate(
            ['nom' => 'Fournisseur par défaut'],
            ['entreprise' => 'Espace DIVA']
        );
    }
}
