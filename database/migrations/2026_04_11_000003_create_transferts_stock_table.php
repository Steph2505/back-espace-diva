<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transferts_stock', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('magasin_source_id')->constrained('magasins')->cascadeOnDelete();
            $table->foreignId('magasin_destination_id')->constrained('magasins')->cascadeOnDelete();
            $table->integer('quantite');
            $table->enum('statut', ['en_attente', 'confirmé', 'annulé'])->default('en_attente');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transferts_stock');
    }
};
