<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Un transfert peut contenir plusieurs articles : les articles et quantités passent
 * de transferts_stock (un seul article) à une table de lignes.
 *
 * Les colonnes article_id et quantite de transferts_stock sont conservées mais deviennent
 * facultatives (héritage) ; les transferts existants sont recopiés en une ligne chacun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lignes_transfert_stock', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transfert_stock_id')->constrained('transferts_stock')->cascadeOnDelete();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->unsignedInteger('quantite');
            $table->timestamps();

            $table->unique(['transfert_stock_id', 'article_id']);
        });

        // Reprise de l'existant : chaque transfert devient un transfert à une ligne
        $now = now();
        $lignes = DB::table('transferts_stock')
            ->whereNotNull('article_id')
            ->get(['id', 'article_id', 'quantite', 'created_at'])
            ->map(fn ($t) => [
                'transfert_stock_id' => $t->id,
                'article_id'         => $t->article_id,
                'quantite'           => $t->quantite,
                'created_at'         => $t->created_at ?? $now,
                'updated_at'         => $t->created_at ?? $now,
            ])->all();

        if ($lignes) {
            DB::table('lignes_transfert_stock')->insert($lignes);
        }

        // Les nouveaux transferts ne renseignent plus ces deux colonnes
        DB::statement('ALTER TABLE transferts_stock MODIFY article_id BIGINT UNSIGNED NULL, MODIFY quantite INT NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('lignes_transfert_stock');
    }
};
