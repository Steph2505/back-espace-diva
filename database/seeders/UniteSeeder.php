<?php

namespace Database\Seeders;

use App\Models\Unite;
use Illuminate\Database\Seeder;

class UniteSeeder extends Seeder
{
    public function run(): void
    {
        $unites = ['Pièce', 'Carton', 'Ballot', 'Sachet', 'Sac', 'Flacon', 'Kilogramme', 'Lot'];

        foreach ($unites as $nom) {
            Unite::firstOrCreate(['nom' => $nom]);
        }
    }
}
