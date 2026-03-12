<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bons_livraison', function (Blueprint $table) {
            $table->id();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('client_id')->constrained('clients');
            $table->foreignId('commande_client_id')->nullable()->constrained('commandes_clients')->nullOnDelete();
            $table->foreignId('depot_id')->constrained('depots');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('numero', 30)->unique();
            $table->date('date_bl');
            $table->enum('statut', ['brouillon', 'valide', 'facture', 'annule'])->default('brouillon');
            $table->decimal('total_ht', 15, 2)->default(0);
            $table->decimal('total_tva', 15, 2)->default(0);
            $table->decimal('total_ttc', 15, 2)->default(0);
            $table->text('adresse_livraison')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('valide_at')->nullable();
            $table->foreignId('valide_par')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['client_id', 'statut']);
        });

        Schema::create('bons_livraison_lignes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bon_livraison_id')->constrained('bons_livraison')->onDelete('cascade');
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->foreignId('commande_ligne_id')->nullable()->constrained('commandes_clients_lignes')->nullOnDelete();
            $table->integer('ordre')->default(0);
            $table->string('designation');
            $table->decimal('quantite', 15, 4)->default(1);
            $table->decimal('prix_unitaire_ht', 15, 4)->default(0);
            $table->decimal('remise_pct', 5, 2)->default(0);
            $table->decimal('prix_net_ht', 15, 4)->default(0);
            $table->decimal('taux_tva', 5, 2)->default(0);
            $table->decimal('montant_tva', 15, 4)->default(0);
            $table->decimal('montant_ttc', 15, 4)->default(0);
            $table->decimal('cout_unitaire', 15, 4)->default(0)->comment('CMUP au moment de la livraison');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bons_livraison_lignes');
        Schema::dropIfExists('bons_livraison');
    }
};
