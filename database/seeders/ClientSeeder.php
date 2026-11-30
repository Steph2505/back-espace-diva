<?php

namespace Database\Seeders;

use App\Models\Client;
use Illuminate\Database\Seeder;

class ClientSeeder extends Seeder
{
    public function run(): void
    {
        // Client sans magasin : utilisable depuis tous les magasins
        Client::firstOrCreate(
            ['nom' => 'Client par défaut'],
            ['type_client' => 'detail']
        );
    }
}
