<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouvements_caisse', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caisse_id')->constrained('caisses');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['encaissement', 'decaissement', 'depot_banque', 'retrait_banque']);
            $table->string('libelle');
            $table->decimal('montant', 15, 2);
            $table->decimal('solde_avant', 15, 2);
            $table->decimal('solde_apres', 15, 2);
            $table->string('document_type', 50)->nullable();
            $table->unsignedBigInteger('document_id')->nullable();
            $table->date('date_mouvement');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['caisse_id', 'date_mouvement']);
        });

        Schema::create('mouvements_banque', function (Blueprint $table) {
            $table->id();
            $table->foreignId('banque_id')->constrained('banques');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['credit', 'debit', 'virement_interne']);
            $table->string('libelle');
            $table->decimal('montant', 15, 2);
            $table->decimal('solde_avant', 15, 2);
            $table->decimal('solde_apres', 15, 2);
            $table->string('document_type', 50)->nullable();
            $table->unsignedBigInteger('document_id')->nullable();
            $table->date('date_operation');
            $table->date('date_valeur')->nullable();
            $table->string('reference')->nullable();
            $table->boolean('rapproche')->default(false);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['banque_id', 'date_operation']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements_banque');
        Schema::dropIfExists('mouvements_caisse');
    }
};
