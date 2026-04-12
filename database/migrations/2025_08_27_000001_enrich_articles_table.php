<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->decimal('prix_achat', 10, 2)->default(0)->after('type_stock');
            $table->decimal('prix_vente_detail', 10, 2)->default(0)->after('prix_achat');
            $table->decimal('prix_vente_gros', 10, 2)->default(0)->after('prix_vente_detail');
            $table->string('code_barre', 50)->nullable()->after('prix_vente_gros');
            $table->string('image', 255)->nullable()->after('code_barre');
            $table->string('unite', 20)->default('pièce')->after('image');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['prix_achat', 'prix_vente_detail', 'prix_vente_gros', 'code_barre', 'image', 'unite']);
        });
    }
};
