<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('factures_clients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('bon_livraison_id')->nullable()->constrained('bons_livraison')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('mode_reglement_id')->nullable()->constrained('modes_reglement')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_facture');
            $table->date('date_echeance')->nullable();
            $table->enum('statut', ['brouillon', 'validee', 'partiellement_payee', 'payee', 'annulee'])->default('brouillon');
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('total_remise', 15, 2)->default(0);
            $table->decimal('total_tva', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);
            $table->decimal('montant_paye', 15, 2)->default(0);
            $table->decimal('montant_restant', 15, 2)->default(0);
            $table->decimal('remise_globale_pct', 5, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamp('validee_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id', 'statut']);
            $table->index(['date_echeance', 'statut']);
        });

        Schema::create('factures_clients_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('facture_client_id')->constrained('factures_clients')->onDelete('cascade');
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->integer('ordre')->default(0);
            $table->string('designation');
            $table->text('description')->nullable();
            $table->decimal('quantite', 15, 4)->default(1);
            $table->decimal('prix_unitaire_ht', 15, 4)->default(0);
            $table->decimal('remise_pct', 5, 2)->default(0);
            $table->decimal('montant_remise', 15, 4)->default(0);
            $table->decimal('prix_net_ht', 15, 4)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('montant_tva', 15, 4)->default(0);
            $table->decimal('montant_ttc', 15, 4)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('factures_clients_lignes');
        Schema::dropIfExists('factures_clients');
    }
};
