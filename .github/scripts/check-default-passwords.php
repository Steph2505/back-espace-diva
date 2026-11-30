<?php
// Signale les comptes créés par UserSeeder qui ont encore le mot de passe « password ».
// Lancé par le workflow dans le dossier du site : php < check-default-passwords.php
// Lecture seule. Affiche « DEFAUT <email> » pour chaque compte concerné.

require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$comptes = ['superadmin@diva.sn', 'admin@diva.sn', 'gestionnaire@diva.sn'];

foreach ($comptes as $email) {
    $hash = App\Models\User::where('email', $email)->value('password');
    if ($hash && Illuminate\Support\Facades\Hash::check('password', $hash)) {
        echo "DEFAUT {$email}\n";
    }
}

echo "Contrôle des mots de passe par défaut : terminé.\n";
