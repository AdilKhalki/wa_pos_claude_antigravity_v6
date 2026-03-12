<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventaires', function (Blueprint $table) {
            $table->id();
            $table->foreignId('depot_id')->constrained('depots');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_inventaire');
            $table->enum('statut', ['en_cours', 'valide', 'annule'])->default('en_cours');
            $table->text('notes')->nullable();
            $table->timestamp('valide_at')->nullable();
            $table->timestamps();
        });

        Schema::create('inventaires_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inventaire_id')->constrained('inventaires')->onDelete('cascade');
            $table->foreignId('article_id')->constrained('articles');
            $table->decimal('stock_theorique', 15, 4)->default(0);
            $table->decimal('stock_reel', 15, 4)->default(0);
            $table->decimal('ecart', 15, 4)->storedAs('stock_reel - stock_theorique');
            $table->decimal('cout_unitaire', 15, 4)->default(0);
            $table->decimal('valeur_ecart', 15, 4)->default(0);
            $table->text('commentaire')->nullable();
            $table->timestamps();
            $table->unique(['inventaire_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventaires_lignes');
        Schema::dropIfExists('inventaires');
    }
};
