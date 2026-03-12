<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_mouvements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained('articles');
            $table->foreignId('depot_id')->constrained('depots');
            $table->foreignId('depot_destination_id')->nullable()->constrained('depots');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['entree', 'sortie', 'transfert', 'inventaire', 'ajustement']);
            $table->string('document_type', 50)->nullable()->comment('bon_livraison, bon_reception, inventaire, etc.');
            $table->unsignedBigInteger('document_id')->nullable();
            $table->string('document_numero', 30)->nullable();
            $table->decimal('quantite', 15, 4);
            $table->decimal('cout_unitaire', 15, 4)->default(0);
            $table->decimal('cout_total', 15, 4)->default(0);
            $table->decimal('stock_avant', 15, 4)->default(0);
            $table->decimal('stock_apres', 15, 4)->default(0);
            $table->string('motif')->nullable();
            $table->timestamp('date_mouvement');
            $table->timestamps();
            $table->index(['document_type', 'document_id']);
            $table->index(['article_id', 'depot_id', 'date_mouvement']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_mouvements');
    }
};
