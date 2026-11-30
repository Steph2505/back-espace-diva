<?php
// Contrôle du .env du serveur, lancé par le workflow AVANT la copie des fichiers.
// Lu depuis l'entrée standard : php < check-env.php, dans le dossier du site.
// N'affiche jamais une valeur, seulement des numéros de ligne et des noms de clés.
//
// Codes de sortie : 4 = .env absent, 5 = [À FOURNIR] restant, 6 = APP_KEY inutilisable.

$fichier = '.env';

if (!is_file($fichier)) {
    echo ".env absent sur le serveur : le créer (voir .env.example) puis relancer.\n";
    exit(4);
}

$lignes = file($fichier, FILE_IGNORE_NEW_LINES);
$aFournir = [];
$cle = null;

foreach ($lignes as $i => $ligne) {
    $ligne = rtrim($ligne, "\r");

    if (strpos($ligne, 'À FOURNIR') !== false) {
        $aFournir[] = ($i + 1) . ' : ' . trim(strtok($ligne, '='));
    }

    // Première définition de APP_KEY, comme phpdotenv (dépôt immuable : la première gagne).
    if ($cle === null && preg_match('/^\s*(?:export\s+)?APP_KEY\s*=\s*(.*)$/', $ligne, $m)) {
        $valeur = trim($m[1]);
        if (preg_match('/^"([^"]*)"/', $valeur, $q) || preg_match("/^'([^']*)'/", $valeur, $q)) {
            $valeur = $q[1];
        } else {
            $valeur = trim(preg_replace('/\s+#.*$/', '', $valeur));
        }
        $cle = $valeur;
    }
}

if ($aFournir) {
    echo "Valeurs [À FOURNIR] restantes dans le .env (ligne : clé) :\n  " . implode("\n  ", $aFournir) . "\n";
    exit(5);
}

// Même règle que Laravel (EncryptionServiceProvider + Encrypter::supported, AES-256-CBC) :
// « base64:... » est décodé, et la clé obtenue doit faire exactement 32 octets.
if ($cle === null || $cle === '') {
    echo "APP_KEY absente ou vide dans le .env : toutes les pages répondraient 500.\n";
    exit(6);
}

$brute = str_starts_with($cle, 'base64:') ? base64_decode(substr($cle, 7)) : $cle;

if ($brute === false || mb_strlen($brute, '8bit') !== 32) {
    echo "APP_KEY présente mais inutilisable (" . (str_starts_with($cle, 'base64:') ? 'base64' : 'texte brut')
        . ", " . ($brute === false ? 'non décodable' : mb_strlen($brute, '8bit') . ' octets au lieu de 32')
        . ") : toutes les pages répondraient 500.\n";
    exit(6);
}

echo "Contrôle du .env : OK.\n";
