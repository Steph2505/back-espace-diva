<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Suppression définitive des sous-catégories : un article n'est rattaché qu'à une catégorie.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Sécurité : un article qui n'avait que sa sous-catégorie garde la catégorie correspondante
        DB::statement('UPDATE articles a JOIN sous_categories sc ON sc.id = a.sous_categorie_id
                       SET a.categorie_id = sc.categorie_id WHERE a.categorie_id IS NULL');

        Schema::table('articles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('sous_categorie_id');
        });
        Schema::dropIfExists('sous_categories');
    }

    public function down(): void
    {
        Schema::create('sous_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categorie_id')->constrained('categories')->cascadeOnDelete();
            $table->string('entitled', 100);
            $table->timestamps();
        });
        Schema::table('articles', function (Blueprint $table) {
            $table->foreignId('sous_categorie_id')->nullable()->after('categorie_id')
                  ->constrained('sous_categories')->nullOnDelete();
        });
    }
};
