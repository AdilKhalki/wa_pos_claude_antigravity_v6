<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles')->onDelete('cascade');
            $table->foreignId('depot_id')->constrained('depots')->onDelete('cascade');
            $table->decimal('quantite', 15, 4)->default(0);
            $table->decimal('cout_moyen', 15, 4)->default(0);
            $table->decimal('valeur', 15, 4)->storedAs('quantite * cout_moyen');
            $table->timestamps();
            $table->unique(['article_id', 'depot_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
