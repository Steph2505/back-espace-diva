<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('type_stocks', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 80)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        // Valeurs historiques ('physique', 'service') + celles déjà utilisées par les articles
        $noms = collect(['physique', 'service'])
            ->merge(DB::table('articles')->whereNotNull('type_stock')->where('type_stock', '!=', '')->distinct()->pluck('type_stock'))
            ->unique()
            ->values();

        $now = now();
        DB::table('type_stocks')->insert(
            $noms->map(fn ($nom) => ['nom' => $nom, 'created_at' => $now, 'updated_at' => $now])->all()
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('type_stocks');
    }
};
