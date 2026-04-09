<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('operations', function (Blueprint $table) {
            $table->id();
            $table->string('number_operation');
            $table->string('reference')->nullable();
            $table->string('status')->nullable();
            $table->unsignedBigInteger('magasin_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->foreign('magasin_id')->references('id')->on('magasins');
            $table->boolean('type_operation')->default(true);
            $table->foreign('user_id')->references('id')->on('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operations');
    }
};
