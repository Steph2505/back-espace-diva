<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Le seuil d'alerte saisi sur l'article (articles.qte_alert) devient le seuil réellement utilisé :
 * stocks.qty_min valait 5 pour tout le monde. On aligne les stocks existants sur leur article.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            UPDATE stocks s
            JOIN articles a ON a.id = s.article_id
            SET s.qty_min = CAST(a.qte_alert AS UNSIGNED)
            WHERE a.qte_alert REGEXP '^[0-9]+$'
        ");
    }

    public function down(): void
    {
        // Les anciennes valeurs (5 par défaut) ne sont pas conservées : rien à restaurer
    }
};
